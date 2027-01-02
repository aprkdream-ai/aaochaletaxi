<?php

namespace App\Http\Controllers\Public;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\InvoiceController;
use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Tenant;
use App\Notifications\OperatorBookingAlert;
use App\Services\Booking\BookingService;
use App\Services\Booking\CollectionService;
use App\Services\Finance\InvoiceService;
use App\Support\Tenancy\TenantContext;
use App\Support\Upi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Customer-facing booking page, authorised by the unguessable public token. */
class BookingTrackController extends Controller
{
    public function __construct(private TenantContext $context, private BookingService $bookings) {}

    public function show(string $token): View
    {
        [$booking, $tenant] = $this->resolve($token);
        $booking->load(['category', 'stops', 'trip.vehicle', 'trip.driver', 'review', 'payments']);
        $due = CollectionService::due($booking, $tenant);
        $upi = $due ? Upi::link($tenant, $due, $booking) : null;

        return view('public.booking-track', [
            'booking' => $booking, 'tenant' => $tenant,
            'otp' => $booking->status === BookingStatus::Assigned ? $this->bookings->tripOtp($booking->trip) : null,
            'canCancel' => in_array($booking->status, [BookingStatus::Enquiry, BookingStatus::Quoted, BookingStatus::Confirmed, BookingStatus::Assigned], true),
            'due' => $due, 'upiId' => $upi ? Upi::id($tenant) : null, 'upiLink' => $upi, 'qr' => $upi ? Upi::qr($upi) : null,
            'invoice' => app(InvoiceService::class)->activeInvoice($booking),
        ]);
    }

    public function cancel(Request $request, string $token): RedirectResponse
    {
        [$booking, $tenant] = $this->resolve($token);
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        if ($booking->status === BookingStatus::Started || ! $booking->status->isOpen()) {
            return back()->withErrors(['reason' => __('This booking can no longer be cancelled online. Please call the operator.')]);
        }
        $this->bookings->cancel($booking, __('Cancelled by customer: :r', ['r' => $data['reason']]), null);
        $tenant->ownerUser()?->notify(new OperatorBookingAlert('cancelled_by_customer', $booking));

        return back()->with('success', __('Your booking has been cancelled. Any refund is processed as per the cancellation policy.'));
    }

    public function review(Request $request, string $token): RedirectResponse
    {
        [$booking] = $this->resolve($token);
        abort_unless($booking->status === BookingStatus::Completed, 403);
        if ($booking->review()->exists()) {
            return back()->withErrors(['rating' => __('You have already rated this trip.')]);
        }
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1000']]);
        $review = new BookingReview(['booking_id' => $booking->id, 'rating' => $data['rating'], 'comment' => $data['comment'] ?? null]);
        $review->customer_user_id = $booking->customer_user_id;
        $review->save();

        return back()->with('success', __('Thank you for your feedback!'));
    }

    /** "I have paid": tells the business to check its bank app. Booking money never passes through the platform. */
    public function claim(string $token, CollectionService $collections): RedirectResponse
    {
        [$booking, $tenant] = $this->resolve($token);
        if ($collections->claim($booking, $tenant)) {
            $tenant->ownerUser()?->notify(new OperatorBookingAlert('payment_claimed', $booking->refresh()));
        }

        return back()->with('success', __('Thank you! :op will check and confirm your payment.', ['op' => $tenant->name]));
    }

    public function invoice(string $token): Response
    {
        [$booking] = $this->resolve($token);
        $invoice = app(InvoiceService::class)->activeInvoice($booking);
        abort_unless($invoice, 404);

        return InvoiceController::renderPdf($invoice);
    }

    /** @return array{0: Booking, 1: Tenant} */
    private function resolve(string $token): array
    {
        abort_unless(strlen($token) === 40, 404);
        $booking = Booking::withoutGlobalScopes()->where('public_token', $token)->firstOrFail();
        $tenant = Tenant::findOrFail($booking->tenant_id);
        $this->context->set($tenant);

        return [Booking::query()->findOrFail($booking->id), $tenant];
    }
}
