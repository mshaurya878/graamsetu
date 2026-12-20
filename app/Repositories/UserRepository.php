<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * UserRepository
 *
 * Data-access layer for the `users` table and related role/security tables.
 * All queries use PDO prepared statements – never interpolated user input.
 *
 * Table dependencies:
 *   users, roles, user_roles, login_security_events
 */
class UserRepository
{
    private \PDO $db;

    // Fields that callers are allowed to mass-update via update()
    private const UPDATABLE_FIELDS = [
        'username', 'email', 'full_name', 'phone',
        'status', 'profile_photo', 'address', 'city',
        'state', 'pincode', 'bio',
    ];

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    // ------------------------------------------------------------------ //
    //  READ METHODS
    // ------------------------------------------------------------------ //

    /**
     * Find a single user by their internal integer primary key.
     *
     * @param int $id  Primary key value.
     * @return array|null  Associative row or null when not found.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /**
     * Find a user by username (case-insensitive via LOWER()).
     *
     * @param string $username
     * @return array|null
     */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1'
        );
        $stmt->execute([':username' => trim($username)]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /**
     * Find a user by email address (case-insensitive).
     *
     * @param string $email
     * @return array|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1'
        );
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /**
     * Find a user by their UUID public identifier.
     *
     * @param string $publicId  UUID string (36 chars).
     * @return array|null
     */
    public function findByPublicId(string $publicId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE public_id = :public_id LIMIT 1'
        );
        $stmt->execute([':public_id' => $publicId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    // ------------------------------------------------------------------ //
    //  WRITE METHODS
    // ------------------------------------------------------------------ //

    /**
     * Insert a new user row and return the new auto-increment ID.
     *
     * Expected keys in $data:
     *   public_id, username, email, password_hash,
     *   full_name, phone, status
     *
     * @param array $data
     * @return int  Newly created user ID.
     * @throws \RuntimeException on DB failure.
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users
                (public_id, username, email, password_hash, full_name, phone, status, created_at, updated_at)
             VALUES
                (:public_id, :username, :email, :password_hash, :full_name, :phone, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );

        $ok = $stmt->execute([
            ':public_id'     => $data['public_id'],
            ':username'      => $data['username'],
            ':email'         => $data['email'],
            ':password_hash' => $data['password_hash'],
            ':full_name'     => $data['full_name'],
            ':phone'         => $data['phone'] ?? null,
            ':status'        => $data['status'] ?? 'active',
        ]);

        if (!$ok) {
            throw new \RuntimeException('Failed to create user record.');
        }

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update allowed fields for an existing user.
     * Only keys present in UPDATABLE_FIELDS are applied – extras are silently ignored.
     *
     * @param int   $id    User primary key.
     * @param array $data  Associative array of fields to update.
     * @return bool  True when at least one row was affected.
     */
    public function update(int $id, array $data): bool
    {
        // Filter to allowed fields only
        $filtered = array_intersect_key($data, array_flip(self::UPDATABLE_FIELDS));

        if (empty($filtered)) {
            return false;
        }

        $setParts = [];
        $params   = [':id' => $id];

        foreach ($filtered as $field => $value) {
            $setParts[]          = "`{$field}` = :{$field}";
            $params[":{$field}"] = $value;
        }

        // Always bump updated_at
        $setParts[] = 'updated_at = UTC_TIMESTAMP()';

        $sql  = 'UPDATE users SET ' . implode(', ', $setParts) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    /**
     * Stamp the user's last_login_at to the current UTC timestamp.
     *
     * @param int $id
     * @return void
     */
    public function updateLastLogin(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET last_login_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    /**
     * Change the status column for a user ('active', 'suspended', 'banned', etc.).
     *
     * @param int    $id
     * @param string $status
     * @return bool
     */
    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET status = :status, updated_at = UTC_TIMESTAMP() WHERE id = :id'
        );
        $stmt->execute([':status' => $status, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Overwrite the password hash and record when the change occurred.
     *
     * @param int    $id
     * @param string $hash  Bcrypt / Argon2 hash produced by password_hash().
     * @return bool
     */
    public function updatePasswordHash(int $id, string $hash): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET password_hash        = :hash,
                 password_changed_at  = UTC_TIMESTAMP(),
                 updated_at           = UTC_TIMESTAMP()
             WHERE id = :id'
        );
        $stmt->execute([':hash' => $hash, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // ------------------------------------------------------------------ //
    //  PAGINATION / LISTING
    // ------------------------------------------------------------------ //

    /**
     * Fetch a paginated list of users, optionally filtered by status.
     *
     * @param int    $page     1-based page number.
     * @param int    $perPage  Rows per page.
     * @param string $status   Leave empty to return all statuses.
     * @return array{data: array, total: int}
     */
    public function getAllPaginated(int $page, int $perPage, string $status = ''): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage)); // cap at 200 to avoid massive pulls
        $offset  = ($page - 1) * $perPage;

        $whereSql = '';
        $params   = [];

        if ($status !== '') {
            $whereSql         = 'WHERE status = :status';
            $params[':status'] = $status;
        }

        // Total count
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM users {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Data rows – use bindValue for LIMIT/OFFSET integers (PDO cannot bind them as named params without casting)
        $dataSql  = "SELECT id, public_id, username, email, full_name, phone, status,
                            created_at, last_login_at, profile_photo
                     FROM users {$whereSql}
                     ORDER BY created_at DESC
                     LIMIT :limit OFFSET :offset";

        $dataStmt = $this->db->prepare($dataSql);

        foreach ($params as $key => $val) {
            $dataStmt->bindValue($key, $val);
        }

        $dataStmt->bindValue(':limit',  $perPage, \PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset,  \PDO::PARAM_INT);
        $dataStmt->execute();

        $data = $dataStmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'data'  => $data,
            'total' => $total,
        ];
    }

    // ------------------------------------------------------------------ //
    //  ROLE MANAGEMENT
    // ------------------------------------------------------------------ //

    /**
     * Assign a role to a user (idempotent – ignores duplicate key errors).
     *
     * @param int      $userId      Target user.
     * @param int      $roleId      Role to assign.
     * @param int|null $assignedBy  Admin user ID performing the assignment, or null.
     * @return bool
     */
    public function assignRole(int $userId, int $roleId, ?int $assignedBy): bool
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO user_roles (user_id, role_id, assigned_by, assigned_at)
             VALUES (:user_id, :role_id, :assigned_by, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':role_id'     => $roleId,
            ':assigned_by' => $assignedBy,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Return the names of all roles assigned to a user.
     *
     * @param int $userId
     * @return string[]  e.g. ['citizen', 'provider']
     */
    public function getUserRoles(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.name
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id
             ORDER BY r.name'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN, 0);
    }

    /**
     * Look up a role's integer ID by its slug name.
     *
     * @param string $name  e.g. 'citizen', 'provider', 'admin'
     * @return int|null
     */
    public function getRoleIdByName(string $name): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM roles WHERE name = :name LIMIT 1'
        );
        $stmt->execute([':name' => $name]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    // ------------------------------------------------------------------ //
    //  ANALYTICS / COUNTS
    // ------------------------------------------------------------------ //

    /**
     * Return row counts grouped by user status column.
     * Result format: [ ['status' => 'active', 'count' => 120], ... ]
     *
     * @return array
     */
    public function countByStatus(): array
    {
        $stmt = $this->db->prepare(
            'SELECT status, COUNT(*) AS count FROM users GROUP BY status ORDER BY status'
        );
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
