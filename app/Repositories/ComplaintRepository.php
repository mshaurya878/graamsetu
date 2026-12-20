<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * ComplaintRepository
 *
 * Handles all database operations for complaints and complaint updates.
 * Uses PDO with prepared statements exclusively.
 */
class ComplaintRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Insert a new complaint record.
     *
     * @param array $data  Expected keys: reference_number, submitted_by, complaint_type,
     *                     subject, description, location, priority
     * @return int  The newly inserted complaint ID.
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO complaints
                    (reference_number, submitted_by, complaint_type, subject,
                     description, location, priority, status, created_at, updated_at)
                VALUES
                    (:reference_number, :submitted_by, :complaint_type, :subject,
                     :description, :location, :priority, 'submitted', NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':reference_number' => $data['reference_number'],
            ':submitted_by'     => $data['submitted_by'],
            ':complaint_type'   => $data['complaint_type'],
            ':subject'          => $data['subject'],
            ':description'      => $data['description'],
            ':location'         => $data['location'] ?? null,
            ':priority'         => $data['priority'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Find a single complaint by its primary key.
     *
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.full_name AS submitter_name
               FROM complaints c
               LEFT JOIN users u ON u.id = c.submitted_by
              WHERE c.id = :id
              LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Find a complaint by its human-readable reference number.
     *
     * @param string $reference  e.g. GS-2024-00000001
     * @return array|null
     */
    public function findByReference(string $reference): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.full_name AS submitter_name
               FROM complaints c
               LEFT JOIN users u ON u.id = c.submitted_by
              WHERE c.reference_number = :reference
              LIMIT 1"
        );
        $stmt->execute([':reference' => $reference]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Return all complaints submitted by a specific citizen.
     *
     * @param int $userId
     * @return array
     */
    public function findByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM complaints
              WHERE submitted_by = :user_id
              ORDER BY created_at DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Return a paginated list of all complaints (admin use).
     *
     * @param int    $page
     * @param int    $perPage
     * @param string $statusFilter  Optional status to filter by.
     * @return array  ['data' => [...], 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getAllPaginated(int $page, int $perPage, string $statusFilter = ''): array
    {
        $page    = max(1, $page);
        $offset  = ($page - 1) * $perPage;
        $params  = [];
        $where   = '';

        if ($statusFilter !== '') {
            $where            = 'WHERE c.status = :status';
            $params[':status'] = $statusFilter;
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM complaints c $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $params[':limit']  = $perPage;
        $params[':offset'] = $offset;

        $stmt = $this->db->prepare(
            "SELECT c.*, u.full_name AS submitter_name
               FROM complaints c
               LEFT JOIN users u ON u.id = c.submitted_by
               $where
              ORDER BY c.created_at DESC
              LIMIT :limit OFFSET :offset"
        );

        // Bind integer params explicitly to avoid string quoting issues
        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }
        $stmt->execute();

        return [
            'data'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Update the status of a complaint, optionally assigning it to a staff member.
     *
     * @param int      $id
     * @param string   $status
     * @param int|null $assignedTo
     * @return bool
     */
    public function updateStatus(int $id, string $status, ?int $assignedTo = null): bool
    {
        $sql = "UPDATE complaints
                   SET status = :status,
                       assigned_to = :assigned_to,
                       updated_at  = NOW()
                 WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':status'      => $status,
            ':assigned_to' => $assignedTo,
            ':id'          => $id,
        ]);
    }

    /**
     * Append a status-update / note entry to a complaint's timeline.
     *
     * @param int         $complaintId
     * @param int         $updatedBy
     * @param string|null $prevStatus
     * @param string      $newStatus
     * @param string|null $publicMsg
     * @param string|null $internalNote
     * @return int  Newly inserted complaint_update ID.
     */
    public function addUpdate(
        int     $complaintId,
        int     $updatedBy,
        ?string $prevStatus,
        string  $newStatus,
        ?string $publicMsg,
        ?string $internalNote
    ): int {
        $sql = "INSERT INTO complaint_updates
                    (complaint_id, updated_by, previous_status, new_status,
                     public_message, internal_note, created_at)
                VALUES
                    (:complaint_id, :updated_by, :previous_status, :new_status,
                     :public_message, :internal_note, NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':complaint_id'    => $complaintId,
            ':updated_by'      => $updatedBy,
            ':previous_status' => $prevStatus,
            ':new_status'      => $newStatus,
            ':public_message'  => $publicMsg,
            ':internal_note'   => $internalNote,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Fetch timeline entries for a complaint.
     *
     * @param int  $complaintId
     * @param bool $includeInternal  Pass true only for admin/staff views.
     * @return array
     */
    public function getUpdates(int $complaintId, bool $includeInternal = false): array
    {
        $stmt = $this->db->prepare(
            "SELECT cu.*, u.full_name AS updated_by_name
               FROM complaint_updates cu
               LEFT JOIN users u ON u.id = cu.updated_by
              WHERE cu.complaint_id = :complaint_id
              ORDER BY cu.created_at ASC"
        );
        $stmt->execute([':complaint_id' => $complaintId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$includeInternal) {
            foreach ($rows as &$row) {
                $row['internal_note'] = null;
            }
            unset($row);
        }

        return $rows;
    }

    /**
     * Return a count of complaints grouped by status.
     *
     * @return array  Associative: ['submitted' => N, 'in_progress' => N, ...]
     */
    public function countByStatus(): array
    {
        $stmt = $this->db->query(
            "SELECT status, COUNT(*) AS cnt
               FROM complaints
              GROUP BY status"
        );
        $rows   = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $row) {
            $result[$row['status']] = (int) $row['cnt'];
        }
        return $result;
    }

    /**
     * Generate a unique reference number in GS-YYYY-XXXXXXXX format.
     *
     * Queries the DB to guarantee uniqueness by checking existing references
     * for the current year and picking the next sequential number.
     *
     * @return string  e.g. GS-2024-00000001
     */
    public function generateReferenceNumber(): string
    {
        $year = date('Y');

        // Find the highest sequence for this year
        $stmt = $this->db->prepare(
            "SELECT reference_number
               FROM complaints
              WHERE reference_number LIKE :prefix
              ORDER BY id DESC
              LIMIT 1"
        );
        $stmt->execute([':prefix' => "GS-{$year}-%"]);
        $last = $stmt->fetchColumn();

        if ($last) {
            // Extract the numeric part (last 8 chars) and increment
            $parts    = explode('-', $last);
            $sequence = (int) end($parts) + 1;
        } else {
            $sequence = 1;
        }

        // Verify the generated reference does not already exist (race-condition guard)
        do {
            $reference = sprintf('GS-%s-%08d', $year, $sequence);
            $check     = $this->db->prepare(
                "SELECT COUNT(*) FROM complaints WHERE reference_number = :ref"
            );
            $check->execute([':ref' => $reference]);
            if ((int) $check->fetchColumn() === 0) {
                break;
            }
            $sequence++;
        } while (true);

        return $reference;
    }
}
