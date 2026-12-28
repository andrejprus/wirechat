<?php

namespace Wirechat\Wirechat\Http\Requests;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;

/**
 * The attachment route takes its panel from the query string, so the panel and
 * its guard are set here: authorize() runs before the controller.
 */
#[FailOnUnknownFields(false)]
class ShowAttachmentRequest extends FormRequest
{
    private Panel $panel;

    protected function prepareForValidation(): void
    {
        // Before anything is added to the query, which the signature covers. A
        // link that expired, or was altered, works for nobody.
        // The route that renews a link has none to show; it runs every other check.
        abort_if(Wirechat::storage()->linkMinutes() !== null && ! $this->routeIs('wirechat.attachment.link')
            && ! $this->hasValidRelativeSignature(), 403);

        $registry = app(PanelRegistry::class);
        // Only ids of registered panels: PanelRegistry::get() would also load a
        // provider class that the visitor names.
        $id = $this->query('panel');
        $panel = (is_string($id) ? $registry->all()[$id] ?? null : null) ?? $registry->getDefault();

        $this->panel = $panel;
        $registry->setCurrent($panel->getId());

        Auth::shouldUse($panel->authenticatedGuard() ?? abort(401));

        // The model helpers read input, and the route's id wins over a query value.
        $this->merge(['attachment' => $this->route('attachment')]);
    }

    public function authorize(): bool
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);
        abort_unless(Access::panel($user, $this->panel), 404);

        return true;
    }

    /**
     * The requested attachment, or a 404. Whether the user may have it is
     * checked by the controller, which answers the same 404. modelOrFail() is
     * not used: its JSON error names the missing id.
     */
    public function attachment(): Attachment
    {
        return $this->model('attachment', Wirechat::attachmentModelClass()) ?? abort(404);
    }
}
