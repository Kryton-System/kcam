<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\School\Models\School;
use App\Http\Requests\UpdateSchoolSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchoolSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.edit', ['school' => $this->school($request)]);
    }

    public function update(UpdateSchoolSettingsRequest $request): RedirectResponse
    {
        $school = $this->school($request);
        $oldLogo = $school->logo;
        $newLogo = $request->file('logo')?->store("schools/{$school->id}/logo", 'local');

        $school->fill($request->schoolData());

        if ($newLogo !== null) {
            $school->logo = $newLogo;
        }

        $oldSignature = $school->principal_signature;
        $newSignature = $request->file('principal_signature')?->store("schools/{$school->id}/signature", 'local');

        if ($newSignature !== null) {
            $school->principal_signature = $newSignature;
        }

        $school->save();

        // Old files go only after the new paths are saved, so a failed save never loses them.
        foreach ([[$newLogo, $oldLogo], [$newSignature, $oldSignature]] as [$new, $old]) {
            if ($new !== null && $old !== null) {
                Storage::disk('local')->delete($old);
            }
        }

        return redirect()->route('settings.edit')->with('success', __('settings.flash.updated'));
    }

    /**
     * School logo for any signed in user of that school.
     */
    public function logo(Request $request): StreamedResponse
    {
        $logo = $this->school($request)->logo;
        abort_if($logo === null || ! Storage::disk('local')->exists($logo), 404);

        return Storage::disk('local')->response($logo);
    }

    private function school(Request $request): School
    {
        $schoolId = $request->user()?->school_id;
        abort_if($schoolId === null, 404);

        return School::query()->findOrFail($schoolId);
    }
}
