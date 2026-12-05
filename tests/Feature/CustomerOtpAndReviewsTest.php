<?php

namespace Tests\Feature;

use App\Mail\CustomerOtpMail;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Database\Seeders\PatcheeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerOtpAndReviewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PatcheeDataSeeder::class);
    }

    public function test_header_icon_links_to_customer_login_for_guests(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee(route('customer.login'), false);
    }

    public function test_customer_can_login_with_gmail_verification_code_and_redirect_to_product(): void
    {
        Mail::fake();

        $product = Product::where('is_active', true)->firstOrFail();

        // Visit login page with redirect back to product reviews
        $this->get(route('customer.login', ['redirect' => '/products/'.$product->slug.'#reviews']))
            ->assertStatus(200)
            ->assertSee('SEND VERIFICATION CODE');

        // Request OTP
        $this->post(route('customer.otp.send'), [
            'name' => 'Farhana Rahman',
            'email' => 'farhana.bd@gmail.com',
        ])->assertRedirect(route('customer.login'));

        $sentCode = null;
        Mail::assertSent(CustomerOtpMail::class, function (CustomerOtpMail $mail) use (&$sentCode): bool {
            $sentCode = $mail->code;

            return $mail->hasTo('farhana.bd@gmail.com') && strlen($mail->code) === 6;
        });

        $this->assertNotNull($sentCode);

        // Wrong OTP fails
        $this->post(route('customer.otp.verify'), [
            'email' => 'farhana.bd@gmail.com',
            'code' => $sentCode === '000000' ? '111111' : '000000',
        ])->assertSessionHasErrors('code');

        $this->assertGuest();

        // Valid OTP logs customer in & redirects to product reviews
        $verifyResponse = $this->post(route('customer.otp.verify'), [
            'email' => 'farhana.bd@gmail.com',
            'code' => $sentCode,
        ]);

        $verifyResponse->assertRedirect('/products/'.$product->slug.'#reviews');
        $this->assertAuthenticated();

        $user = User::where('email', 'farhana.bd@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Farhana Rahman', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse((bool) $user->is_admin);
    }

    public function test_guest_cannot_submit_review_without_login(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        $this->post(route('product.reviews.store', $product->slug), [
            'rating' => 5,
            'title' => 'Love it',
            'comment' => 'Amazing canvas tote bag quality!',
        ])->assertRedirect(route('customer.login', ['redirect' => '/products/'.$product->slug.'#reviews']));

        $this->assertSame(0, ProductReview::count());
    }

    public function test_customer_review_stays_hidden_until_admin_approves_it(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();
        $customer = User::where('email', 'customer@thepatchee.com')->firstOrFail();
        $admin = User::where('is_admin', true)->firstOrFail();

        // Customer submits review
        $this->actingAs($customer)
            ->post(route('product.reviews.store', $product->slug), [
                'rating' => 5,
                'title' => 'Best Canvas Tote Bag!',
                'comment' => 'Super sturdy canvas fabric and fits my 15-inch laptop easily.',
            ])
            ->assertRedirect(route('product.show', $product->slug).'#reviews');

        $review = ProductReview::firstOrFail();
        $this->assertFalse($review->is_approved);

        // Guest viewing product does NOT see unapproved review or aggregateRating
        $this->app['auth']->logout();
        $beforeApproval = $this->get('/products/'.$product->slug);
        $beforeApproval->assertStatus(200);
        $beforeApproval->assertDontSee('Best Canvas Tote Bag!');
        $beforeApproval->assertDontSee('"aggregateRating"', false);

        // Admin sees pending review and approves it
        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertStatus(200)
            ->assertSee('Best Canvas Tote Bag!')
            ->assertSee('Pending');

        $this->actingAs($admin)
            ->post(route('admin.reviews.approve', $review->id))
            ->assertRedirect();

        $this->assertTrue($review->fresh()->is_approved);

        // Now public product page shows the approved review and Google aggregateRating JSON-LD
        $this->app['auth']->logout();
        $afterApproval = $this->get('/products/'.$product->slug);
        $afterApproval->assertStatus(200);
        $afterApproval->assertSee('Best Canvas Tote Bag!');
        $afterApproval->assertSee('Super sturdy canvas fabric');
        $afterApproval->assertSee('"@type":"AggregateRating"', false);

        // Admin can hide (unapprove) it again
        $this->actingAs($admin)
            ->post(route('admin.reviews.unapprove', $review->id))
            ->assertRedirect();

        $this->assertFalse($review->fresh()->is_approved);
    }
}
