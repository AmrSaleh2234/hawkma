<?php

namespace Modules\Consultants\Services;

use Modules\Consultants\Models\TrainingSession;
use Modules\Consultants\Notifications\ConsultantPromotedNotification;
use Modules\Core\Enums\ErrorCode;
use Modules\Core\Exceptions\BusinessException;
use Modules\Users\Models\User;

/**
 * The training pipeline between an approved join-request and a public,
 * bookable consultant: admins schedule one or more sessions with the
 * trainee, then promote him once coaching is done.
 */
class TrainingService
{
    public function schedule(User $trainee, array $data, User $actor): TrainingSession
    {
        $this->assertTrainee($trainee);

        return $trainee->trainingSessions()->create($data + ['scheduled_by' => $actor->id]);
    }

    public function deleteSession(User $trainee, TrainingSession $session): void
    {
        $this->assertTrainee($trainee);

        $session->delete();
    }

    /**
     * Promote: the consultant becomes publicly listed and bookable.
     * The admin sets a password that the consultant will use to log in.
     * An email with the credentials is sent to the consultant.
     */
    public function promote(User $trainee, string $password): User
    {
        $this->assertTrainee($trainee);

        $trainee->forceFill([
            'consultant_stage' => 'active',
            'password' => $password,
        ])->save();

        $trainee->notify(new ConsultantPromotedNotification($trainee->email, $password));

        return $trainee;
    }

    /**
     * Send an active consultant back to the training stage: he disappears
     * from the admin consultants list and the public catalog until he is
     * promoted again. Sessions and availability rows are kept.
     */
    public function sendBack(User $consultant): User
    {
        if (! $consultant->isConsultant() || $consultant->consultant_stage !== 'active') {
            throw new BusinessException(ErrorCode::NotFound, __('consultants::training.not_returnable'), 404);
        }

        $consultant->forceFill(['consultant_stage' => 'training'])->save();

        return $consultant;
    }

    private function assertTrainee(User $user): void
    {
        if (! $user->isTrainee()) {
            throw new BusinessException(ErrorCode::NotFound, __('consultants::training.not_trainee'), 404);
        }
    }
}
