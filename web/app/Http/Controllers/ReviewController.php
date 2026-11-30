<?php

namespace App\Http\Controllers;

use App\Models\InternProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function storeReview(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'intern_id' => ['required', 'exists:intern_profiles,id'],
            'score_1' => ['required', 'integer', 'min:1', 'max:10'],
            'score_2' => ['required', 'integer', 'min:1', 'max:10'],
            'score_3' => ['required', 'integer', 'min:1', 'max:10'],
            'comment_text' => ['required', 'string', 'min:10', 'max:1500'],
        ]);

        $intern = InternProfile::findOrFail($data['intern_id']);
        abort_unless(
            in_array($intern->status, ['ACTIVE', 'COMPLETED'], true) && $intern->start_date?->lte(today()),
            422,
            'Evaluasi baru bisa diisi setelah magang dimulai.'
        );

        if ($user->isIntern()) {
            abort_unless($user->internProfile?->id === $intern->id, 403, 'Hanya dapat mengirim evaluasi untuk periode magang Anda sendiri.');
            abort_unless($intern->mentor_id !== null, 422, 'Mentor pembimbing belum ditetapkan.');
            $direction = 'INTERN_TO_MENTOR';
            $mentorId = $intern->mentor_id;
            $rubric = [
                'bimbingan' => (int) $data['score_1'],
                'arahan' => (int) $data['score_2'],
                'fasilitas' => (int) $data['score_3'],
            ];
        } elseif ($user->isMentor()) {
            abort_unless($user->mentorProfile && $intern->mentor_id === $user->mentorProfile->id, 403, 'Anda hanya diizinkan menilai anak magang bimbingan Anda sendiri.');
            $direction = 'MENTOR_TO_INTERN';
            $mentorId = $user->mentorProfile->id;
            $rubric = [
                'disiplin' => (int) $data['score_1'],
                'komunikasi' => (int) $data['score_2'],
                'kualitas_proyek' => (int) $data['score_3'],
            ];
        } else {
            abort(403, 'Super Admin bertindak sebagai pengawas eksekutif.');
        }

        if (Review::where('intern_id', $intern->id)->where('direction', $direction)->exists()) {
            return redirect()->route('dashboard', ['tab' => 'reviews'])
                ->withErrors(['review' => 'Evaluasi untuk periode magang ini sudah pernah dikirimkan (1 akun = 1 review per arah).']);
        }

        Review::create([
            'intern_id' => $intern->id,
            'mentor_id' => $mentorId,
            'direction' => $direction,
            'score_overall' => (int) round(($data['score_1'] + $data['score_2'] + $data['score_3']) / 3),
            'rubric_scores' => $rubric,
            'comment_text' => $data['comment_text'],
        ]);

        return redirect()->route('dashboard', ['tab' => 'reviews'])
            ->with('status', 'Evaluasi Blind Review berhasil dikirim. Jika pasangan bimbingan sudah mengisi, isi review otomatis terbuka.');
    }
}
