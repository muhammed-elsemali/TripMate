<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Safety headers on every web response.
 *
 * - X-Content-Type-Options: the browser must not "guess" file types (stops some script tricks).
 * - X-Frame-Options: no other website may show TripMate inside a frame (stops click-jacking).
 * - Referrer-Policy: other websites only see "tripmate.example", never the full address
 *   (a shared trip link /t/<token> must not leak to Google Fonts or other sites).
 * - Permissions-Policy: TripMate only uses "keep the screen on" (driver card) and full screen.
 *   Camera, microphone, location and payment are switched off.
 *
 * No Content-Security-Policy on purpose: the app uses inline styles and Google Fonts,
 * and a wrong CSP silently breaks pages. See docs/security.md.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Over https (e.g. the share tunnel), the session cookie is "secure" (sent only over https).
        if ($request->isSecure()) {
            config(['session.secure' => true]);
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), screen-wake-lock=(self), fullscreen=(self)');

        return $response;
    }
}
