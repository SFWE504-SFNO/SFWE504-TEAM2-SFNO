<?php

/*
| Shared code for the alert status endpoints (acknowledge, escalate, close).
*/
class AlertAction
{
    /**
     * Loads the alert named by {"alert_id"} in the JSON body.
     * Returns [user, body, alertModel, alert]; stops with 400/401/403/404.
     */
    public static function load(array $roles): array
    {
        $user = AuthMiddleware::requireRole($roles);

        $body = Request::json();
        $id = Request::id($body, 'alert_id');

        $model = new Alert((new Database())->connect());
        $alert = $model->getById($id);

        if (!$alert) {
            Response::error('Alert not found', 404);
        }

        return [$user, $body, $model, $alert];
    }

    /** Optional free-text note from the body, saved on the alert_history row */
    public static function note(array $body): ?string
    {
        if (!isset($body['notes'])) {
            return null;
        }

        return substr(trim((string) $body['notes']), 0, 1000) ?: null;
    }
}
