// Dates the server prints are written in this zone when the profile names none
// (App\\Moderation\\ViewerZone). The same zone the chat formats its times in.
import { timeZone } from './wirechat/locale';

const zone = timeZone();

if (zone) {
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `wirechat_zone=${encodeURIComponent(zone)}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
}
