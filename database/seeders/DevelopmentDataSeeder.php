<?php

namespace Database\Seeders;

use App\Enums\InnovationPriority;
use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use App\Models\Innovation;
use App\Models\InnovationActivity;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DevelopmentDataSeeder extends Seeder
{
    private const TEAM_NAMES = ['ITA', 'DATA', 'ITS', 'Corporate', 'Research', 'Other'];

    private const TITLE_PREFIX = 'DEV SAMPLE - ';

    private const DESCRIPTION_PREFIX = 'Development-only sample: ';

    /**
     * @var array<string, array{name: string, email: string, teams: list<string>}>
     */
    private const DEVELOPMENT_USERS = [
        'ita_data' => [
            'name' => 'Innovation Roadmap Development Employee 1',
            'email' => 'roadmap.dev.ita-data@example.test',
            'teams' => ['ITA', 'DATA'],
        ],
        'its_corporate' => [
            'name' => 'Innovation Roadmap Development Employee 2',
            'email' => 'roadmap.dev.its-corporate@example.test',
            'teams' => ['ITS', 'Corporate'],
        ],
        'research_other' => [
            'name' => 'Innovation Roadmap Development Employee 3',
            'email' => 'roadmap.dev.research-other@example.test',
            'teams' => ['Research', 'Other'],
        ],
    ];

    /**
     * Run the development-only seeder.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DevelopmentDataSeeder may only run in local or testing environments.');
        }

        DB::transaction(function (): void {
            $teams = Team::query()
                ->whereIn('name', self::TEAM_NAMES)
                ->get()
                ->keyBy('name');

            $missingTeams = array_values(array_diff(self::TEAM_NAMES, $teams->keys()->all()));

            if ($missingTeams !== []) {
                throw new RuntimeException('Run TeamSeeder first. Missing teams: '.implode(', ', $missingTeams));
            }

            $users = $this->developmentUsers();

            foreach (self::DEVELOPMENT_USERS as $userKey => $userData) {
                foreach ($userData['teams'] as $teamName) {
                    $users[$userKey]->teams()->syncWithoutDetaching([$teams[$teamName]->id]);
                }
            }

            foreach ($this->sampleInnovations() as $index => $sampleInnovation) {
                $team = $teams[$sampleInnovation['team']];
                $user = $users[$sampleInnovation['userKey']];
                $responsiblePerson = $sampleInnovation['responsible'] ? $user : null;
                $innovation = $this->findOrCreateInnovation($sampleInnovation, $team, $user, $responsiblePerson, $index);
                $createdAt = CarbonImmutable::instance($innovation->created_at)->utc();

                $this->ensureActivity(
                    $innovation,
                    $user,
                    'innovation_created',
                    $createdAt,
                    null,
                );

                $oldStatus = $sampleInnovation['status'] === InnovationStatus::Planned->value
                    ? InnovationStatus::InProgress->value
                    : InnovationStatus::Planned->value;

                $this->ensureActivity(
                    $innovation,
                    $user,
                    'status_changed',
                    $createdAt->addDays(7),
                    [
                        'old' => $oldStatus,
                        'new' => $sampleInnovation['status'],
                    ],
                );

                if ($sampleInnovation['anticipatedReleaseDate'] !== null) {
                    $this->ensureActivity(
                        $innovation,
                        $user,
                        'anticipated_release_date_changed',
                        $createdAt->addDays(14),
                        [
                            'old' => null,
                            'new' => $sampleInnovation['anticipatedReleaseDate'],
                        ],
                    );
                }

                if ($index % 4 === 0) {
                    $this->ensureActivity(
                        $innovation,
                        $user,
                        'description_updated',
                        $createdAt->addDays(10),
                        null,
                    );
                }
            }
        });
    }

    /**
     * @return array<string, User>
     */
    private function developmentUsers(): array
    {
        $users = [];

        foreach (self::DEVELOPMENT_USERS as $userKey => $userData) {
            $user = User::query()->firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Str::random(64),
                    'email_verified_at' => null,
                ],
            );

            if ($user->name !== $userData['name'] || $user->is_admin || $user->managedTeams()->exists()) {
                throw new RuntimeException('A reserved development account exists with unexpected account or role data.');
            }

            $users[$userKey] = $user;
        }

        return $users;
    }

    /**
     * @param  array{team: string, userKey: string, title: string, description: string, type: string, status: string, priority: ?string, startDate: ?string, anticipatedReleaseDate: ?string, responsible: bool}  $sampleInnovation
     */
    private function findOrCreateInnovation(
        array $sampleInnovation,
        Team $team,
        User $creator,
        ?User $responsiblePerson,
        int $index,
    ): Innovation {
        $title = self::TITLE_PREFIX.$sampleInnovation['title'];
        $description = self::DESCRIPTION_PREFIX.$sampleInnovation['description'];
        $matchingInnovations = Innovation::query()->where('title', $title)->get();

        if ($matchingInnovations->count() > 1) {
            throw new RuntimeException("Multiple innovations use the reserved development title [{$title}].");
        }

        if ($matchingInnovations->isNotEmpty()) {
            $innovation = $matchingInnovations->first();

            if (! str_starts_with($innovation->description, self::DESCRIPTION_PREFIX)
                || (int) $innovation->owning_team_id !== (int) $team->id
                || (int) $innovation->created_by_user_id !== (int) $creator->id
                || (int) $innovation->responsible_user_id !== (int) $responsiblePerson?->id) {
                throw new RuntimeException("The reserved development innovation [{$title}] belongs to unexpected data.");
            }

            return $innovation;
        }

        $createdAt = CarbonImmutable::now('UTC')
            ->subMonths(2 + ($index % 6))
            ->startOfDay()
            ->addHours(9);

        $innovation = $team->innovations()->make([
            'title' => $title,
            'description' => $description,
            'type' => $sampleInnovation['type'],
            'status' => $sampleInnovation['status'],
            'priority' => $sampleInnovation['priority'],
            'start_date' => $sampleInnovation['startDate'],
            'anticipated_release_date' => $sampleInnovation['anticipatedReleaseDate'],
        ]);
        $innovation->creator()->associate($creator);

        if ($responsiblePerson !== null) {
            $innovation->responsiblePerson()->associate($responsiblePerson);
        }

        $innovation->created_at = $createdAt;
        $innovation->updated_at = $createdAt;
        $innovation->save();

        return $innovation;
    }

    /**
     * @param  array<string, string|null>|null  $details
     */
    private function ensureActivity(
        Innovation $innovation,
        User $actor,
        string $eventType,
        CarbonImmutable $occurredAt,
        ?array $details,
    ): void {
        $activityExists = InnovationActivity::query()
            ->where('innovation_id', $innovation->id)
            ->where('event_type', $eventType)
            ->exists();

        if ($activityExists) {
            return;
        }

        DB::table('innovation_activities')->insert([
            'innovation_id' => $innovation->id,
            'actor_user_id' => $actor->id,
            'event_type' => $eventType,
            'occurred_at' => $occurredAt->format('Y-m-d H:i:s'),
            'details' => $details === null ? null : json_encode($details, JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * @return list<array{team: string, userKey: string, title: string, description: string, type: string, status: string, priority: ?string, startDate: ?string, anticipatedReleaseDate: ?string, responsible: bool}>
     */
    private function sampleInnovations(): array
    {
        return [
            [
                'team' => 'ITA',
                'userKey' => 'ita_data',
                'title' => 'Identity Lifecycle Automation',
                'description' => 'Automates account provisioning, access changes, and timely deactivation across core internal systems.',
                'type' => InnovationType::Application->value,
                'status' => InnovationStatus::InProgress->value,
                'priority' => InnovationPriority::High->value,
                'startDate' => '2026-09-01',
                'anticipatedReleaseDate' => '2027-02-28',
                'responsible' => true,
            ],
            [
                'team' => 'ITA',
                'userKey' => 'ita_data',
                'title' => 'Endpoint Compliance Dashboard',
                'description' => 'Summarizes device compliance, patch status, and remediation work for technology operations.',
                'type' => InnovationType::InternalTool->value,
                'status' => InnovationStatus::Planned->value,
                'priority' => InnovationPriority::Medium->value,
                'startDate' => '2027-01-15',
                'anticipatedReleaseDate' => '2027-06-30',
                'responsible' => true,
            ],
            [
                'team' => 'ITA',
                'userKey' => 'ita_data',
                'title' => 'Access Review Operating Model',
                'description' => 'Standardizes quarterly application access reviews and records accountable approvers.',
                'type' => InnovationType::BusinessProcess->value,
                'status' => InnovationStatus::Completed->value,
                'priority' => InnovationPriority::Low->value,
                'startDate' => '2025-02-01',
                'anticipatedReleaseDate' => '2025-09-30',
                'responsible' => false,
            ],
            [
                'team' => 'DATA',
                'userKey' => 'ita_data',
                'title' => 'Customer Data Quality Monitor',
                'description' => 'Flags missing, duplicated, and out-of-range customer data before it reaches reporting workflows.',
                'type' => InnovationType::Application->value,
                'status' => InnovationStatus::InProgress->value,
                'priority' => InnovationPriority::High->value,
                'startDate' => '2026-06-01',
                'anticipatedReleaseDate' => '2027-03-31',
                'responsible' => true,
            ],
            [
                'team' => 'DATA',
                'userKey' => 'ita_data',
                'title' => 'Analytics Catalog',
                'description' => 'Provides searchable definitions, owners, and refresh expectations for trusted analytics assets.',
                'type' => InnovationType::InternalTool->value,
                'status' => InnovationStatus::Planned->value,
                'priority' => InnovationPriority::Medium->value,
                'startDate' => '2027-04-01',
                'anticipatedReleaseDate' => '2027-12-31',
                'responsible' => true,
            ],
            [
                'team' => 'DATA',
                'userKey' => 'ita_data',
                'title' => 'Warehouse Cost Allocation',
                'description' => 'Improves the allocation of warehouse compute and storage costs to business reporting domains.',
                'type' => InnovationType::FeatureEnhancement->value,
                'status' => InnovationStatus::OnHold->value,
                'priority' => InnovationPriority::Low->value,
                'startDate' => '2026-04-01',
                'anticipatedReleaseDate' => null,
                'responsible' => true,
            ],
            [
                'team' => 'ITS',
                'userKey' => 'its_corporate',
                'title' => 'Network Access Modernization',
                'description' => 'Evaluates a simpler, policy-driven approach to secure network access for staff and managed devices.',
                'type' => InnovationType::Application->value,
                'status' => InnovationStatus::Planned->value,
                'priority' => InnovationPriority::High->value,
                'startDate' => null,
                'anticipatedReleaseDate' => null,
                'responsible' => true,
            ],
            [
                'team' => 'ITS',
                'userKey' => 'its_corporate',
                'title' => 'Service Desk Workflow Refresh',
                'description' => 'Reduces handoffs for common service requests with clearer routing and request status visibility.',
                'type' => InnovationType::BusinessProcess->value,
                'status' => InnovationStatus::InProgress->value,
                'priority' => InnovationPriority::Medium->value,
                'startDate' => '2026-11-01',
                'anticipatedReleaseDate' => '2027-04-01',
                'responsible' => true,
            ],
            [
                'team' => 'ITS',
                'userKey' => 'its_corporate',
                'title' => 'Endpoint Lifecycle Standard',
                'description' => 'Documents a consistent device lifecycle from procurement and deployment through secure retirement.',
                'type' => InnovationType::StandardCertification->value,
                'status' => InnovationStatus::Completed->value,
                'priority' => InnovationPriority::Low->value,
                'startDate' => '2025-04-01',
                'anticipatedReleaseDate' => '2025-12-15',
                'responsible' => false,
            ],
            [
                'team' => 'Corporate',
                'userKey' => 'its_corporate',
                'title' => 'Policy Knowledge Assistant',
                'description' => 'Helps employees locate approved policy guidance and directs them to the authoritative source.',
                'type' => InnovationType::InternalTool->value,
                'status' => InnovationStatus::Planned->value,
                'priority' => InnovationPriority::High->value,
                'startDate' => '2027-01-01',
                'anticipatedReleaseDate' => '2027-06-30',
                'responsible' => true,
            ],
            [
                'team' => 'Corporate',
                'userKey' => 'its_corporate',
                'title' => 'Procurement Approval Redesign',
                'description' => 'Clarifies approval paths and status updates for common purchasing requests.',
                'type' => InnovationType::BusinessProcess->value,
                'status' => InnovationStatus::OnHold->value,
                'priority' => InnovationPriority::Medium->value,
                'startDate' => '2026-07-01',
                'anticipatedReleaseDate' => null,
                'responsible' => true,
            ],
            [
                'team' => 'Corporate',
                'userKey' => 'its_corporate',
                'title' => 'Records Retention Standard',
                'description' => 'Defines retention and review practices for shared corporate records and working documents.',
                'type' => InnovationType::StandardCertification->value,
                'status' => InnovationStatus::InProgress->value,
                'priority' => InnovationPriority::Low->value,
                'startDate' => null,
                'anticipatedReleaseDate' => '2027-09-30',
                'responsible' => true,
            ],
            [
                'team' => 'Research',
                'userKey' => 'research_other',
                'title' => 'Research Grant Pipeline',
                'description' => 'Tracks grant milestones, submission readiness, and reporting obligations across research teams.',
                'type' => InnovationType::Application->value,
                'status' => InnovationStatus::InProgress->value,
                'priority' => InnovationPriority::High->value,
                'startDate' => '2026-09-01',
                'anticipatedReleaseDate' => '2027-03-31',
                'responsible' => true,
            ],
            [
                'team' => 'Research',
                'userKey' => 'research_other',
                'title' => 'Laboratory Asset Register',
                'description' => 'Creates a shared inventory of laboratory equipment, service dates, and accountable custodians.',
                'type' => InnovationType::InternalTool->value,
                'status' => InnovationStatus::Planned->value,
                'priority' => InnovationPriority::Medium->value,
                'startDate' => '2027-04-01',
                'anticipatedReleaseDate' => '2027-12-31',
                'responsible' => true,
            ],
            [
                'team' => 'Research',
                'userKey' => 'research_other',
                'title' => 'Publication Metadata Standard',
                'description' => 'Aligns publication metadata and repository handoffs with the organization’s research reporting needs.',
                'type' => InnovationType::StandardCertification->value,
                'status' => InnovationStatus::OnHold->value,
                'priority' => InnovationPriority::Low->value,
                'startDate' => '2026-01-01',
                'anticipatedReleaseDate' => null,
                'responsible' => false,
            ],
            [
                'team' => 'Other',
                'userKey' => 'research_other',
                'title' => 'Innovation Intake Portal',
                'description' => 'Improves intake questions and triage visibility for ideas submitted across the organization.',
                'type' => InnovationType::FeatureEnhancement->value,
                'status' => InnovationStatus::Planned->value,
                'priority' => InnovationPriority::Medium->value,
                'startDate' => '2027-02-15',
                'anticipatedReleaseDate' => '2027-08-30',
                'responsible' => true,
            ],
            [
                'team' => 'Other',
                'userKey' => 'research_other',
                'title' => 'Cross-Team Idea Triage',
                'description' => 'Sets a lightweight, repeatable process for reviewing ideas that span multiple owning teams.',
                'type' => InnovationType::BusinessProcess->value,
                'status' => InnovationStatus::InProgress->value,
                'priority' => InnovationPriority::High->value,
                'startDate' => '2026-12-01',
                'anticipatedReleaseDate' => '2027-05-31',
                'responsible' => true,
            ],
            [
                'team' => 'Other',
                'userKey' => 'research_other',
                'title' => 'Portfolio Metrics',
                'description' => 'Agrees on a practical set of definitions for portfolio reporting and review discussions.',
                'type' => InnovationType::OtherDevelopment->value,
                'status' => InnovationStatus::Completed->value,
                'priority' => null,
                'startDate' => null,
                'anticipatedReleaseDate' => null,
                'responsible' => false,
            ],
        ];
    }
}
