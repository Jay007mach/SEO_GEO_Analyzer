<?php
declare(strict_types=1);

namespace OptimAI\Services;

use OptimAI\Repositories\AuditRepository;

/**
 * AuditComparisonService
 * Compare two audits side-by-side: score deltas, new issues, fixed issues, regressions.
 */
class AuditComparisonService
{
    private AuditRepository $auditRepo;

    public function __construct()
    {
        $this->auditRepo = new AuditRepository();
    }

    /**
     * Compare two audits and return a structured report.
     *
     * @param int $auditIdA  The older audit (baseline)
     * @param int $auditIdB  The newer audit (comparison)
     * @return array ComparisonReport
     */
    public function compare(int $auditIdA, int $auditIdB): array
    {
        $auditA = $this->auditRepo->findById($auditIdA);
        $auditB = $this->auditRepo->findById($auditIdB);

        if (!$auditA || !$auditB) {
            return ['error' => 'One or both audits not found'];
        }

        $scoreDeltas = $this->computeScoreDeltas($auditA, $auditB);
        $db = getDB();

        $stmtA = $db->prepare("SELECT * FROM audit_issues WHERE audit_id = ?");
        $stmtA->execute([$auditIdA]);
        $issuesA = $stmtA->fetchAll();

        $stmtB = $db->prepare("SELECT * FROM audit_issues WHERE audit_id = ?");
        $stmtB->execute([$auditIdB]);
        $issuesB = $stmtB->fetchAll();

        $mapA = $this->indexByCheckId($issuesA);
        $mapB = $this->indexByCheckId($issuesB);

        $newIssues = [];
        $fixedIssues = [];
        $regressions = [];
        $unchanged = [];

        foreach ($mapB as $checkId => $issueB) {
            if (!isset($mapA[$checkId])) {
                if ($issueB['status'] === 'fail') {
                    $newIssues[] = $issueB;
                }
            } else {
                $issueA = $mapA[$checkId];
                if ($issueA['status'] === 'pass' && $issueB['status'] === 'fail') {
                    $regressions[] = [
                        'check_id' => $checkId,
                        'title'    => $issueB['title'],
                        'severity' => $issueB['severity'],
                        'category' => $issueB['category'],
                        'was'      => 'pass',
                        'now'      => 'fail',
                    ];
                } elseif ($issueA['status'] === $issueB['status']) {
                    $unchanged[] = $issueB;
                }
            }
        }

        foreach ($mapA as $checkId => $issueA) {
            if ($issueA['status'] !== 'pass') {
                if (!isset($mapB[$checkId]) || $mapB[$checkId]['status'] === 'pass') {
                    $fixedIssues[] = [
                        'check_id' => $checkId,
                        'title'    => $issueA['title'],
                        'severity' => $issueA['severity'],
                        'category' => $issueA['category'],
                    ];
                }
            }
        }

        return [
            'audit_a' => [
                'id'         => $auditA['id'],
                'created_at' => $auditA['created_at'],
                'score_overall' => $auditA['score_overall'],
                'total_issues'  => $auditA['total_issues'],
            ],
            'audit_b' => [
                'id'         => $auditB['id'],
                'created_at' => $auditB['created_at'],
                'score_overall' => $auditB['score_overall'],
                'total_issues'  => $auditB['total_issues'],
            ],
            'score_deltas'  => $scoreDeltas,
            'new_issues'    => $newIssues,
            'fixed_issues'  => $fixedIssues,
            'regressions'   => $regressions,
            'summary' => [
                'new_count'        => count($newIssues),
                'fixed_count'      => count($fixedIssues),
                'regression_count' => count($regressions),
                'overall_delta'    => $scoreDeltas['overall'],
                'improved'         => $scoreDeltas['overall'] > 0,
            ],
        ];
    }

    private function computeScoreDeltas(array $a, array $b): array
    {
        $fields = [
            'overall'  => ['score_overall', 'score_overall'],
            'seo'      => ['score_seo', 'score_seo'],
            'geo'      => ['score_geo', 'score_geo'],
            'security' => ['score_security', 'score_security'],
            'access'   => ['score_access', 'score_access'],
            'bp'       => ['score_bp', 'score_bp'],
        ];

        $deltas = [];
        foreach ($fields as $key => $cols) {
            $valA = (float) ($a[$cols[0]] ?? 0);
            $valB = (float) ($b[$cols[1]] ?? 0);
            $deltas[$key] = round($valB - $valA, 2);
        }

        return $deltas;
    }

    private function indexByCheckId(array $issues): array
    {
        $map = [];
        foreach ($issues as $issue) {
            $map[$issue['check_id']] = $issue;
        }
        return $map;
    }
}
