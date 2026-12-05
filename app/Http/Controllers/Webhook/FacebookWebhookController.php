<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\FacebookPageSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FacebookWebhookController extends Controller
{
    /**
     * Handle Meta Webhook Verification Challenge (GET).
     */
    public function verify(Request $request, FacebookPageSyncService $fbService)
    {
        $config = $fbService->getConfig();
        $expectedToken = $config['webhook_verify_token'];

        $mode = $request->query('hub_mode');
        $token = (string) $request->query('hub_verify_token', '');
        $challenge = (string) $request->query('hub_challenge', '');

        if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * Handle Incoming Facebook Page Feed Webhook Events (POST).
     */
    public function handle(Request $request, FacebookPageSyncService $fbService)
    {
        $config = $fbService->getConfig();

        // Verify X-Hub-Signature-256 when App Secret is configured
        if (!empty($config['app_secret'])) {
            $sigHeader = (string) $request->header('X-Hub-Signature-256', '');
            $expectedSig = 'sha256=' . hash_hmac('sha256', $request->getContent(), $config['app_secret']);

            if ($sigHeader === '' || !hash_equals($expectedSig, $sigHeader)) {
                Log::warning('Facebook webhook rejected: invalid X-Hub-Signature-256.');
                return response()->json(['error' => 'Invalid signature'], 403);
            }
        }

        if (!$config['enabled']) {
            return response()->json(['status' => 'ignored_disabled']);
        }

        $payload = $request->json()->all();
        if (($payload['object'] ?? '') !== 'page') {
            return response()->json(['status' => 'ignored_non_page']);
        }

        $processed = [];
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'feed') {
                    continue;
                }

                $val = $change['value'] ?? [];
                $verb = $val['verb'] ?? '';
                $item = $val['item'] ?? '';
                $postId = $val['post_id'] ?? '';
                $published = $val['published'] ?? 1;

                if ($verb === 'add' && $published && $postId !== '' && in_array($item, ['status', 'photo', 'album', 'post'], true)) {
                    try {
                        $processed[] = $fbService->syncSinglePostById($postId);
                    } catch (\Throwable $e) {
                        Log::error("Facebook webhook sync error for post {$postId}: " . $e->getMessage());
                    }
                }
            }
        }

        return response()->json([
            'status' => 'ok',
            'processed' => $processed,
        ]);
    }
}
