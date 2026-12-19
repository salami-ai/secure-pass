<?php

namespace Tests\Feature;

use App\Mail\ElectionVoteCodeMail;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use App\Models\Estate;
use App\Models\User;
use App\Support\CandidatePhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ElectionCandidatePhotoTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $filesBefore = [];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
        $this->filesBefore = glob(public_path('uploads/candidates/*')) ?: [];
    }

    protected function tearDown(): void
    {
        $after = glob(public_path('uploads/candidates/*')) ?: [];

        foreach (array_diff($after, $this->filesBefore) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_estate_admin_can_upload_replace_and_remove_a_candidate_photo_while_draft(): void
    {
        [$election, $candidate] = $this->draftCandidate();
        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertSee('Upload photo')
            ->assertSee('AN');

        $created = $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), [
                'photo' => $this->pngUpload('passport-secret-name.png', 900, 400),
            ]);

        $created->assertRedirect();
        $created->assertSessionHas('status', 'Candidate photo saved.');

        $candidate->refresh();
        $this->assertMatchesRegularExpression('#^uploads/candidates/[a-f0-9]{32}\.jpg$#', (string) $candidate->photo_path);
        $this->assertStringNotContainsString('passport-secret-name', (string) $candidate->photo_path);
        $full = public_path($candidate->photo_path);
        $this->assertFileExists($full);

        $info = getimagesize($full);
        $this->assertIsArray($info);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
        $this->assertSame($info[0], $info[1]);
        $this->assertLessThanOrEqual(CandidatePhoto::MAX_EDGE, $info[0]);

        $this->actingAs($admin)
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertSee('Replace photo')
            ->assertSee('Remove photo')
            ->assertSee('alt="Ada Nominee"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee(route('elections.candidate-photo', ['file' => basename((string) $candidate->photo_path)]), false)
            ->assertDontSee('/uploads/candidates/', false);

        $this->get(route('elections.candidate-photo', ['file' => basename((string) $candidate->photo_path)]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->get('/candidate-photos/'.str_repeat('a', 32).'.jpg')->assertNotFound();
        $this->get('/candidate-photos/not-a-photo.jpg')->assertNotFound();

        $previous = $full;
        $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), [
                'photo' => UploadedFile::fake()->image('second-face.jpg', 200, 300),
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate photo saved.');

        $candidate->refresh();
        $this->assertFileDoesNotExist($previous);
        $this->assertFileExists(public_path($candidate->photo_path));

        $kept = public_path($candidate->photo_path);
        $this->actingAs($admin)
            ->delete(route('app.elections.candidates.photo.destroy', [$election, $candidate]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate photo removed.');

        $candidate->refresh();
        $this->assertNull($candidate->photo_path);
        $this->assertFileDoesNotExist($kept);
    }

    public function test_photo_changes_are_limited_to_the_owning_estate_and_a_draft_election(): void
    {
        [$election, $candidate] = $this->draftCandidate();
        $mapleAdmin = User::query()->where('email', 'samuel@maplegrovepass.app')->firstOrFail();
        Estate::query()->findOrFail(2)->forceFill(['elections_enabled' => true])->save();

        $other = Election::create([
            'estate_id' => 1,
            'title' => 'Other draft',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'status' => 'draft',
        ]);
        $otherPosition = $other->positions()->create(['title' => 'Secretary', 'sort_order' => 0]);
        $otherCandidate = $otherPosition->candidates()->create(['name' => 'Other Person']);

        $photo = ['photo' => UploadedFile::fake()->image('face.jpg')];

        $this->actingAs($mapleAdmin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), $photo)
            ->assertForbidden();

        $this->actingAs(User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail())
            ->post(route('app.elections.candidates.photo.update', [$election, $otherCandidate]), $photo)
            ->assertNotFound();

        $election->update(['status' => 'open']);

        $this->actingAs(User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail())
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), $photo)
            ->assertForbidden();

        $this->actingAs(User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail())
            ->get(route('app.elections.show', $election))
            ->assertOk()
            ->assertDontSee('Upload photo');

        $this->assertNull($candidate->fresh()->photo_path);
    }

    public function test_invalid_and_oversized_files_are_rejected(): void
    {
        [$election, $candidate] = $this->draftCandidate();
        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), [
                'photo' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
            ])
            ->assertSessionHasErrors('photo');

        $oversized = $this->oversizedJpeg();

        $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), [
                'photo' => $oversized,
            ])
            ->assertSessionHasErrors('photo');

        $this->assertNull($candidate->fresh()->photo_path);
        $this->assertSame($this->filesBefore, glob(public_path('uploads/candidates/*')) ?: []);
    }

    public function test_public_ballot_shows_the_photo_without_changing_the_choice(): void
    {
        $this->seed();

        $election = Election::create([
            'estate_id' => 1,
            'title' => 'Photo ballot',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'status' => 'open',
            'public_vote_token' => Str::random(48),
            'public_vote_enabled' => true,
        ]);
        $position = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $zara = $position->candidates()->create(['name' => 'Zara Other']);
        $ada = $position->candidates()->create(['name' => 'Ada Nominee']);
        ElectionVoter::create([
            'election_id' => $election->id,
            'email' => 'voter@example.com',
        ]);

        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();
        $election->update(['status' => 'draft']);
        $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $ada]), [
                'photo' => UploadedFile::fake()->image('ada.jpg', 500, 700),
            ])
            ->assertRedirect();
        $election->update(['status' => 'open']);
        $ada->refresh();

        $this->post(route('elections.public.email', $election->public_vote_token), [
            'email' => 'voter@example.com',
        ]);
        $code = null;
        Mail::assertSent(ElectionVoteCodeMail::class, function (ElectionVoteCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });
        $this->post(route('elections.public.verify', $election->public_vote_token), [
            'code' => $code,
        ])->assertRedirect();

        $page = $this->get(route('elections.public.show', $election->public_vote_token));
        $page->assertOk();
        $page->assertSeeInOrder([
            'name="choices['.$position->id.']"',
            'value="'.$ada->id.'"',
            'alt="Ada Nominee"',
            'Ada Nominee',
            'name="choices['.$position->id.']"',
            'value="'.$zara->id.'"',
            'ZO',
            'Zara Other',
        ], false);
        $page->assertDontSee('ada.jpg');
        $page->assertSee(route('elections.candidate-photo', ['file' => basename((string) $ada->photo_path)]), false);
        $this->get(route('elections.candidate-photo', ['file' => basename((string) $ada->photo_path)]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->post(route('elections.public.cast', $election->public_vote_token), [
            'confirm' => '1',
            'choices' => [$position->id => $ada->id],
        ])->assertRedirect()
            ->assertSessionHas('vote_notice', 'Your ballot has been recorded.');

        $ballot = ElectionBallot::query()->firstOrFail();
        $this->assertSame($ada->id, $ballot->election_candidate_id);
        $this->assertSame(1, ElectionBallot::query()->count());
    }

    public function test_deleting_a_candidate_removes_the_photo_file(): void
    {
        [$election, $candidate] = $this->draftCandidate();
        $admin = User::query()->where('email', 'ops@oakviewsecurepass.app')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.elections.candidates.photo.update', [$election, $candidate]), [
                'photo' => UploadedFile::fake()->image('face.jpg'),
            ])
            ->assertRedirect();

        $candidate->refresh();
        $full = public_path((string) $candidate->photo_path);
        $this->assertFileExists($full);

        $candidate->delete();

        $this->assertFileDoesNotExist($full);
    }

    public function test_photo_delete_ignores_paths_outside_the_upload_folder(): void
    {
        $favicon = public_path('favicon.ico');
        $this->assertFileExists($favicon);

        CandidatePhoto::delete('../favicon.ico');
        CandidatePhoto::delete('uploads/candidates/../../favicon.ico');
        CandidatePhoto::delete('uploads/candidates/'.str_repeat('a', 32).'.jpg');

        $this->assertFileExists($favicon);
    }

    /**
     * @return array{0: Election, 1: ElectionCandidate}
     */
    private function draftCandidate(): array
    {
        $this->seed();

        $election = Election::create([
            'estate_id' => 1,
            'title' => 'Photo draft',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'status' => 'draft',
        ]);
        $position = $election->positions()->create(['title' => 'Chairman', 'sort_order' => 0]);
        $candidate = $position->candidates()->create(['name' => 'Ada Nominee']);

        return [$election, $candidate];
    }

    private function pngUpload(string $name, int $width, int $height): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'candidate-photo');
        $image = imagecreatetruecolor($width, $height);
        $green = imagecolorallocate($image, 20, 140, 80);
        imagefill($image, 0, 0, $green);
        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function oversizedJpeg(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'candidate-photo');
        $image = imagecreatetruecolor(20, 20);
        imagejpeg($image, $path, 90);
        imagedestroy($image);
        file_put_contents($path, file_get_contents($path).str_repeat(' ', (2048 * 1024) + 100));

        return new UploadedFile($path, 'huge.jpg', 'image/jpeg', null, true);
    }
}
