<?php

declare(strict_types=1);

namespace Prawnwire\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Prawnwire\Webhook;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Lets a request through only when its `Prawnwire-Signature` header is a genuine, fresh signature of the raw body,
 * made with `prawnwire.webhook.secret`. Anything else is a 403 and nothing runs behind it.
 *
 * It is registered as `prawnwire.signature`, for a route of your own when you turn the package route off.
 */
final class VerifyWebhookSignature
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('prawnwire.webhook.secret');
        if (!is_string($secret) || $secret === '') {
            throw new RuntimeException('Set prawnwire.webhook.secret (PRAWNWIRE_WEBHOOK_SECRET) to the whsec_ secret of the endpoint.');
        }
        $tolerance = config('prawnwire.webhook.tolerance', 300);
        $signature = $request->header(Webhook::SIGNATURE_HEADER);

        $valid = Webhook::verifySignature(
            $request->getContent(),
            is_string($signature) ? $signature : '',
            $secret,
            is_numeric($tolerance) ? (int) $tolerance : 300,
        );
        if (!$valid) {
            throw new AccessDeniedHttpException('The Prawnwire webhook signature is not valid.');
        }

        return $next($request);
    }
}
