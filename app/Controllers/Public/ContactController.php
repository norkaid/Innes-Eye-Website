<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;
use App\Models\Branch;
use App\Models\Product;
use App\Services\EnquiryService;
use App\Services\SpamCheck;

class ContactController
{
    public function __construct(private EnquiryService $enquiries) {}

    public function create(Request $request): string
    {
        $product = $request->filled('product')
            ? Product::query()->published()->where('slug', $request->string('product'))->first()
            : null;
        $user = auth_user();

        return view('public/contact', [
            'branches' => Branch::query()->active()->ordered()->get(),
            'product' => $product,
            'user' => $user?->isCustomer() ? $user : null,
        ]);
    }

    public function store(Request $request): Response
    {
        // Port of App\Http\Requests\Contact\StoreEnquiryRequest (+ ChecksSpam).
        $data = validate($request, [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'product' => ['nullable', 'string', 'max:170'],
            'privacy_consent' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'privacy_consent.accepted' => 'Please confirm you agree to us using your details to respond.',
        ]);
        SpamCheck::verify($request);

        $productId = filled($data['product'] ?? null)
            ? Product::query()->published()->where('slug', (string) $data['product'])->value('id')
            : null;

        $result = $this->enquiries->submit(
            array_intersect_key($data, array_flip(['name', 'email', 'phone', 'subject', 'message'])),
            auth_user(),
            $productId !== null ? (int) $productId : null,
        );

        return redirect_route('contact')
            ->with('enquiry_sent', true)
            ->with('enquiry_acknowledged', $result['acknowledged']);
    }
}
