@if ($row['secret'] ?? false)
    <span role="img" aria-label="{{ __('wirechat::secret.title') }}" title="{{ __('wirechat::secret.title') }}" class="shrink-0 text-primary-600 dark:text-primary-400"><x-wirechat::glyph name="lock" bare class="size-3.5" /></span>
@endif
