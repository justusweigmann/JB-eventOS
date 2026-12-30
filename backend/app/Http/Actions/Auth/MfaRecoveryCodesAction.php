<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Auth;

use HiEvents\Http\Actions\BaseAction;
use HiEvents\Models\User;
use HiEvents\Services\Domain\Auth\MfaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MfaRecoveryCodesAction extends BaseAction
{
    public function __construct(
        private readonly MfaService $mfaService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $this->getAuthenticatedUser();
        $userModel = User::findOrFail($user->getId());

        if (! Hash::check($request->input('password'), $userModel->password)) {
            return $this->errorResponse(
                message: __('Invalid password'),
                statusCode: 403,
            );
        }

        $codes = $this->mfaService->regenerateRecoveryCodes($userModel, $request);

        return $this->jsonResponse([
            'recovery_codes' => $codes,
        ]);
    }
}
