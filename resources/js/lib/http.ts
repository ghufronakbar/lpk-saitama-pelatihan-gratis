/** Token CSRF dari cookie XSRF-TOKEN (Laravel), untuk request fetch/XHR biasa. */
export function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}
