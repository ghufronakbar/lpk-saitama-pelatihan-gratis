<?php

use App\Enums\ApplicationStatus as S;

it('hanya draft yang bisa diubah peserta', function () {
    expect(S::Draft->isEditable())->toBeTrue();

    foreach ([S::Submitted, S::InReview, S::Selection, S::Accepted, S::Rejected] as $status) {
        expect($status->isEditable())->toBeFalse();
    }
});

it('mengikuti diagram transisi status', function (S $from, S $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    [S::Draft, S::Submitted, true],
    [S::Draft, S::Accepted, false],
    [S::Submitted, S::InReview, true],
    [S::Submitted, S::Accepted, true],
    [S::Submitted, S::Rejected, true],
    [S::Submitted, S::Draft, false],
    [S::Draft, S::Selection, false],
    [S::Submitted, S::Selection, true],
    [S::InReview, S::Selection, true],
    [S::Selection, S::Accepted, true],
    [S::Selection, S::Rejected, true],
    [S::Selection, S::InReview, true],
    [S::Selection, S::Selection, false],
    [S::Accepted, S::Selection, false],
    [S::InReview, S::Accepted, true],
    [S::Accepted, S::InReview, true],
    [S::Rejected, S::InReview, true],
    [S::Accepted, S::Rejected, false],
    [S::Rejected, S::Draft, false],
]);
