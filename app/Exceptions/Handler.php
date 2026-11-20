<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (QueryException $exception) {
            Log::error('Database operation failed.', [
                'exception_type' => $exception::class,
                'sql_state' => $exception->errorInfo[0] ?? null,
            ]);

            return false;
        });

        $this->reportable(function (TransportExceptionInterface $exception) {
            Log::error('Mail transport failed.', ['exception_type' => $exception::class]);

            return false;
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
