<?php

/*
| Checks the "Authorization: Bearer <token>" header.
|
|   $user = AuthMiddleware::verify();                       // any signed-in user
|   $user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);
|
| Returns the token payload: user_id, username, email, role.
*/
class AuthMiddleware
{
    public static function verify(): array
    {
        $header = self::authorizationHeader();

        if ($header === '' || !preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
            Response::error('Missing token', 401);
        }

        $payload = JwtHelper::verifyToken($m[1]);

        if (empty($payload['user_id']) || empty($payload['role'])) {
            Response::error('Invalid or expired token', 401);
        }

        /* A deactivated account loses access straight away */
        $stmt = (new Database())->connect()->prepare(
            'SELECT is_active FROM users WHERE user_id = :id'
        );
        $stmt->execute([':id' => (int) $payload['user_id']]);
        $active = $stmt->fetchColumn();

        if ($active === false || (int) $active !== 1) {
            Response::error('Account is deactivated or no longer exists', 401);
        }

        $payload['user_id'] = (int) $payload['user_id'];

        ApiLogger::setUser($payload['user_id']);

        return $payload;
    }

    public static function requireRole(array $allowedRoles): array
    {
        $user = self::verify();

        RoleMiddleware::check($user['role'], $allowedRoles);

        return $user;
    }

    /** True when the request carries an Authorization header */
    public static function hasToken(): bool
    {
        return self::authorizationHeader() !== '';
    }

    /**
     * Apache (XAMPP) can drop the Authorization header before PHP sees it,
     * so look in every place it can arrive. backend/.htaccess passes it on.
     */
    private static function authorizationHeader(): string
    {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
            if (!empty($_SERVER[$key])) {
                return trim($_SERVER[$key]);
            }
        }

        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    return trim($value);
                }
            }
        }

        return '';
    }
}
