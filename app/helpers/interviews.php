<?php
declare(strict_types=1);

/**
 * Create the Phase 1 external Jitsi interview room when the matching rule is met.
 * Returns the existing/new interview row, or null when the trigger is not satisfied.
 */
function create_interview_if_ready(PDO $pdo, int $jobId, int $employerId, int $seekerId, string $source): ?array
{
    if (!in_array($source, ['mutual_interest', 'accepted_invitation'], true)) {
        throw new InvalidArgumentException('Invalid interview source.');
    }

    $stmt = $pdo->prepare('SELECT i.*, j.title FROM interests i JOIN jobs j ON j.id=i.job_id WHERE i.job_id=? AND i.employer_id=? AND i.job_seeker_id=? LIMIT 1');
    $stmt->execute([$jobId, $employerId, $seekerId]);
    $interest = $stmt->fetch();

    if ($source === 'mutual_interest') {
        if (!$interest || !(int)$interest['job_seeker_interested'] || !(int)$interest['employer_interested']) {
            return null;
        }
    }

    $stmt = $pdo->prepare('SELECT i.*, j.title FROM interviews i JOIN jobs j ON j.id=i.job_id WHERE i.job_id=? AND i.employer_id=? AND i.job_seeker_id=? LIMIT 1');
    $stmt->execute([$jobId, $employerId, $seekerId]);
    $existing = $stmt->fetch();
    if ($existing) {
        return $existing;
    }

    $stmt = $pdo->prepare('SELECT title FROM jobs WHERE id=? AND employer_id=? AND is_deleted=0 LIMIT 1');
    $stmt->execute([$jobId, $employerId]);
    $job = $stmt->fetch();
    if (!$job) {
        return null;
    }

    $room = 'HireSwipe-' . $jobId . '-' . $employerId . '-' . $seekerId . '-' . bin2hex(random_bytes(6));
    $meetingUrl = 'https://meet.jit.si/' . $room;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO interviews (employer_id,job_seeker_id,job_id,meeting_url,source,status) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$employerId, $seekerId, $jobId, $meetingUrl, $source, 'scheduled']);
        $interviewId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT user_id FROM employer_profiles WHERE id=? LIMIT 1');
        $stmt->execute([$employerId]);
        $employerUserId = (int)$stmt->fetchColumn();
        $stmt = $pdo->prepare('SELECT user_id FROM job_seeker_profiles WHERE id=? LIMIT 1');
        $stmt->execute([$seekerId]);
        $seekerUserId = (int)$stmt->fetchColumn();

        if ($employerUserId) {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id,role_context,type,title,message) VALUES (?,?,?,?,?)");
            $stmt->execute([$employerUserId, 'employer', 'interview_scheduled', 'Interview scheduled', 'An interview was scheduled for ' . $job['title'] . '.']);
        }
        if ($seekerUserId) {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id,role_context,type,title,message) VALUES (?,?,?,?,?)");
            $stmt->execute([$seekerUserId, 'job_seeker', 'interview_scheduled', 'Interview scheduled', 'An interview was scheduled for ' . $job['title'] . '.']);
        }

        $pdo->commit();

        return [
            'id' => $interviewId,
            'employer_id' => $employerId,
            'job_seeker_id' => $seekerId,
            'job_id' => $jobId,
            'meeting_url' => $meetingUrl,
            'source' => $source,
            'status' => 'scheduled',
            'title' => $job['title'],
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
