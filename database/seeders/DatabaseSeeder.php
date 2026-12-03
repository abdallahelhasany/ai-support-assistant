<?php

namespace Database\Seeders;

use App\Actions\IngestArticle;
use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(IngestArticle $ingest): void
    {
        User::updateOrCreate(['email' => 'admin@harborhosting.test'], [
            'name' => 'Mona Admin', 'password' => 'demo-password', 'role' => 'admin',
        ]);
        User::updateOrCreate(['email' => 'agent@harborhosting.test'], [
            'name' => 'Karim Agent', 'password' => 'demo-password', 'role' => 'agent',
        ]);

        foreach ($this->articles() as $data) {
            if (! Article::where('title', $data['title'])->exists()) {
                $ingest->handle($data);
            }
        }
    }

    /**
     * Knowledge base of Harbor Hosting, a fictional web hosting company used for the demo.
     *
     * @return list<array{title:string, category:string, body:string, is_published:bool}>
     */
    private function articles(): array
    {
        return [
            [
                'title' => 'How to reset your password',
                'category' => 'Account',
                'is_published' => true,
                'body' => "If you forgot your password, open the sign in page and choose Forgot password. Enter the email address of your Harbor account and we will send a reset link.\n\nThe reset link is valid for 60 minutes and can be used once. If the email does not arrive within a few minutes, check your spam folder and make sure you used the address you registered with.\n\nAfter you choose a new password, every active session is signed out. Passwords must be at least 12 characters long. If your account uses two-factor authentication, you will still be asked for a code the next time you sign in.",
            ],
            [
                'title' => 'Setting up two-factor authentication',
                'category' => 'Account',
                'is_published' => true,
                'body' => "Two-factor authentication adds a one-time code to your sign in. Open Account settings, choose Security and press Enable two-factor authentication. Scan the QR code with an authenticator app such as Aegis, Authy or Google Authenticator.\n\nEnter the six digit code from the app to confirm. We then show ten recovery codes. Store them somewhere safe, because each code works once and they are the only way back in if you lose your phone.\n\nIf you lose both your phone and your recovery codes, contact support from the email address on the account. We verify ownership before removing two-factor authentication, which can take up to two working days.",
            ],
            [
                'title' => 'Connecting a custom domain',
                'category' => 'Hosting',
                'is_published' => true,
                'body' => "To use your own domain, open your site in the dashboard and choose Domains, then Add custom domain. Type the domain name and press Add.\n\nAt your domain registrar, create a CNAME record for www that points to sites.harborhosting.test. For the bare domain, create an ALIAS or ANAME record with the same target. If your registrar offers neither, use the A records shown on the Domains page.\n\nDNS changes usually take between 10 minutes and 24 hours to spread. Once the domain resolves to Harbor, we issue a free TLS certificate automatically. The padlock appears within about 15 minutes after DNS is correct.",
            ],
            [
                'title' => 'Invoices and billing dates',
                'category' => 'Billing',
                'is_published' => true,
                'body' => "Harbor bills monthly in advance on the day of the month you first subscribed. Annual plans are billed once a year on the same date and include two free months compared with paying monthly.\n\nEvery payment produces a PDF invoice. Open Billing, then Invoices, to download any invoice from the last five years. You can add your company name, address and tax number under Billing details, and they appear on all future invoices.\n\nWe accept Visa, Mastercard and American Express. If a card payment fails, we retry it after 1, 3 and 7 days and email you each time. The site stays online during the retries and is suspended only after the last one fails.",
            ],
            [
                'title' => 'Refund policy',
                'category' => 'Billing',
                'is_published' => true,
                'body' => "You can ask for a full refund within 30 days of your first payment on any new plan. Refunds go back to the original card within 5 to 10 business days.\n\nRenewals are refundable within 7 days of the charge if you have not used more than 10 percent of the plan's monthly bandwidth. Domain registrations and transfers are not refundable once the registry has accepted them.\n\nTo request a refund, send the invoice number to billing support from the account email. We reply within one business day.",
            ],
            [
                'title' => 'Cancelling your subscription',
                'category' => 'Billing',
                'is_published' => true,
                'body' => "You can cancel at any time under Billing, then Subscription, then Cancel plan. Your sites keep running until the end of the period you already paid for, and you will not be charged again.\n\nBefore the period ends, download a backup from the Backups page. After cancellation we keep your files and databases for 14 days, then delete them permanently and cannot restore them.\n\nIf you cancel by mistake during those 14 days, choose Resume plan on the Billing page and your site comes back exactly as it was.",
            ],
            [
                'title' => 'Exporting your site and database',
                'category' => 'Hosting',
                'is_published' => true,
                'body' => "Open the Backups page of your site and press Create backup to build a fresh archive. The archive contains your site files as a zip and your database as an SQL dump.\n\nBackups run automatically every night and are kept for 30 days on the Business plan and 7 days on the Starter plan. A backup of a site under 2 GB is ready in a few minutes, and we email a download link that stays valid for 48 hours.\n\nTo move to another host, restore the SQL dump with the mysql command line client and upload the files by SFTP. SFTP credentials are on the Access page of your site.",
            ],
            [
                'title' => 'Service status and uptime guarantee',
                'category' => 'Platform',
                'is_published' => true,
                'body' => "Harbor guarantees 99.9 percent monthly uptime on every paid plan. Live incidents and maintenance windows are published on our status page, and you can subscribe to updates by email.\n\nIf we miss the guarantee in a month, you receive a service credit: 10 percent of that month's fee for uptime between 99.0 and 99.9 percent, and 25 percent below 99.0 percent. Credits are applied to your next invoice after you ask for them within 30 days.\n\nPlanned maintenance is announced at least 72 hours ahead and happens between 02:00 and 04:00 UTC.",
            ],
            [
                'title' => 'API rate limits',
                'category' => 'Platform',
                'is_published' => true,
                'body' => "The Harbor API allows 600 requests per minute per API token on the Business plan and 120 requests per minute on the Starter plan. Requests over the limit receive HTTP 429 with a Retry-After header telling you how many seconds to wait.\n\nCreate and revoke tokens under Account settings, then API tokens. A token shows its full value only once, at creation. Tokens can be limited to read-only access, which is the safest choice for monitoring scripts.\n\nWebhook deliveries are retried up to six times with growing delays. Verify each delivery by checking the signature header against your webhook signing secret, and rotate that secret from the Webhooks page whenever someone who knew it leaves your team.",
            ],
        ];
    }
}
