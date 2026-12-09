<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AdvancedLogger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AdvancedLogController extends Controller
{
    private $logger;

    public function __construct(AdvancedLogger $logger)
    {
        $this->logger = $logger;
    }

    public function logActivity(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'activities' => 'required|array|max:50',
                'activities.*.action_type' => 'required|string|max:100',
                'activities.*.data' => 'nullable|array',
                'activities.*.timestamp' => 'nullable|string',
                'activities.*.url' => 'nullable|string|max:500',
                'activities.*.page_title' => 'nullable|string|max:200',
            ]);

            foreach ($validated['activities'] as $activity) {
                $actionType = $activity['action_type'];
                $data = $activity['data'] ?? [];
                $description = $this->generateDescription($actionType, $data);

                // Add additional metadata
                $additionalData = [
                    'frontend_data' => $data,
                    'page_title' => $activity['page_title'] ?? null,
                    'frontend_timestamp' => $activity['timestamp'] ?? null,
                    'activity_url' => $activity['url'] ?? null,
                ];

                $this->logger->log($actionType, $description, $additionalData);
            }

            return response()->json([
                'success' => true,
                'message' => 'Activities logged successfully',
                'logged_count' => count($validated['activities'])
            ]);

        } catch (\Exception $e) {
            \Log::error('Advanced logging failed: ' . $e->getMessage(), [
                'request_data' => $request->all(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to log activities'
            ], 500);
        }
    }

    public function logDevTools(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'method' => 'required|string',
                'data' => 'nullable|array',
            ]);

            $this->logger->logDevToolsDetection();

            return response()->json([
                'success' => true,
                'message' => 'DevTools detection logged'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to log DevTools detection'
            ], 500);
        }
    }

    public function logTimeOnPage(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'time_spent' => 'required|integer|min:0',
            ]);

            $this->logger->logTimeOnPage($validated['time_spent']);

            return response()->json([
                'success' => true,
                'message' => 'Time tracking logged'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to log time tracking'
            ], 500);
        }
    }

    private function generateDescription(string $actionType, array $data): string
    {
        switch ($actionType) {
            case 'element_click':
                $element = $data['element'] ?? [];
                return sprintf(
                    'Clicked %s%s%s', 
                    $element['tagName'] ?? 'element',
                    !empty($element['id']) ? ' #' . $element['id'] : '',
                    !empty($element['text']) ? ' ("' . substr($element['text'], 0, 30) . '")' : ''
                );

            case 'devtools_detected':
                $method = $data['method'] ?? 'unknown';
                return "Developer tools detected using {$method} method";

            case 'form_submit':
                $formName = $data['formName'] ?? 'unknown form';
                return "Submitted form: {$formName}";

            case 'clipboard_copy':
                $length = $data['selectionLength'] ?? 0;
                return "Copied {$length} characters to clipboard";

            case 'clipboard_paste':
                return "Pasted content from clipboard";

            case 'window_blur':
                return "Switched away from browser tab/window";

            case 'window_focus':
                $timeAway = $data['timeAway'] ?? 0;
                return "Returned to browser tab after " . round($timeAway / 1000) . " seconds";

            case 'page_scroll':
                $percentage = $data['scrollPercentage'] ?? 0;
                return "Scrolled to {$percentage}% of page";

            case 'keyboard_shortcut':
                $key = $data['key'] ?? 'unknown';
                return "Used keyboard shortcut: {$key}";

            case 'f12_pressed':
                return "Pressed F12 key (potential DevTools access)";

            case 'devtools_shortcut_attempt':
                $key = $data['key'] ?? 'unknown';
                return "Attempted DevTools shortcut: {$key}";

            case 'right_click':
                return "Right-clicked on page";

            case 'text_selection':
                $length = $data['length'] ?? 0;
                return "Selected {$length} characters of text";

            case 'heartbeat':
                $timeOnPage = $data['timeOnPage'] ?? 0;
                return "Active on page for " . round($timeOnPage / 60000) . " minutes";

            case 'user_idle':
                $idleTime = $data['idleTime'] ?? 0;
                return "User idle for " . round($idleTime / 1000) . " seconds";

            case 'page_view':
                return "Viewed page";

            case 'screen_info':
                $screen = $data['screen'] ?? [];
                return sprintf("Screen resolution: %dx%d", $screen['width'] ?? 0, $screen['height'] ?? 0);

            default:
                return ucfirst(str_replace('_', ' ', $actionType));
        }
    }
}
