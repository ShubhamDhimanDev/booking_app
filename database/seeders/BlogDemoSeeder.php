<?php

namespace Database\Seeders;

use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Country;
use Illuminate\Database\Seeder;

/**
 * The "What to ask a career astrologer" article, built from blog sections, as a
 * DRAFT on the default country. Use "Copy to" in admin to reuse its layout.
 *
 *     php artisan db:seed --class=BlogDemoSeeder
 *
 * Safe to run twice: an existing post with the same slug is left untouched.
 */
class BlogDemoSeeder extends Seeder
{
    private const SLUG = 'what-to-ask-a-career-astrologer';

    private const SITE = 'https://astrochaitanya.com';

    public function run()
    {
        $country = Country::where('slug', 'en-in')->first() ?: Country::defaultCountry();
        if (! $country || BlogPost::where('country_id', $country->id)->where('slug', self::SLUG)->exists()) {
            return;
        }

        $author = BlogAuthor::firstOrCreate(['slug' => 'astro-chaitanya'], [
            'name' => 'Astro Chaitanya',
            'job_title' => 'Energy-based Astrologer',
            'bio' => 'Astro Chaitanya is an energy-based astrologer from India and a former Product Manager in the pharmaceutical industry.',
            'photo' => self::SITE . '/wp-content/uploads/2025/01/AC-Logo_1-8.png',
            'url' => self::SITE . '/about-us/',
        ]);

        $category = BlogCategory::firstOrCreate(
            ['country_id' => $country->id, 'slug' => 'career-astrology'],
            ['name' => 'Career Astrology']
        );

        $booking = $country->url('book-your-career-session');

        $post = BlogPost::create([
            'country_id' => $country->id,
            'blog_category_id' => $category->id,
            'blog_author_id' => $author->id,
            'title' => 'What to Ask a Career Astrologer: Questions That Get You Real Answers',
            'title_highlight' => 'Questions That Get You Real Answers',
            'slug' => self::SLUG,
            'eyebrow' => 'Career Astrology Guide',
            'lead' => 'Knowing <strong>what to ask a career astrologer</strong> decides what you take home. A broad question like “How will my career be?” gets a broad answer. One sharp, specific question gets you clarity you can act on.',
            'excerpt' => 'One sharp question beats ten vague ones. Example career questions for job seekers, job changers, students and business owners.',
            'feature_image' => self::SITE . '/wp-content/uploads/2026/11/what-to-ask-a-career-astrologer-1024x576.jpeg',
            'feature_image_alt' => 'A person preparing questions for a career astrologer consultation',
            'cta_label' => 'Book your career session',
            'cta_url' => $booking,
            'status' => 'draft',
            'meta_title' => 'What to Ask a Career Astrologer (12 Example Questions)',
            'meta_description' => 'Not sure what to ask a career astrologer? Learn how to frame one sharp question, with 12 examples for job seekers, job changers, students and business owners.',
        ]);
        $post->syncTagNames('Career questions, Prashnavali, Job astrology');

        foreach ($this->sections($country, $booking) as $order => [$type, $content]) {
            $post->sections()->create(['type' => $type, 'content' => $content, 'sort_order' => $order]);
        }
    }

    private function sections(Country $country, string $booking): array
    {
        return [
            ['key_takeaways', [
                'heading' => 'Key takeaways',
                'items' => implode("\n", [
                    'Bring <strong>one</strong> situation and <strong>one</strong> question, not a list of vague ones.',
                    'A sharp question names a situation, a decision or pattern, and your own role in it.',
                    '“Why” questions lead to root causes, and root causes lead to clarity.',
                    'No birth chart, date or time is needed for a Prashnavali reading.',
                    'A reading gives you a clearer view. The decision stays with you.',
                ]),
            ]],
            ['comparison', [
                'heading' => 'What should you ask a career astrologer?',
                'nav_label' => 'What to ask a career astrologer',
                'intro' => "Most career questions begin as a feeling: “Why am I stuck?” or “Is this the right path?” Those feelings are real, but they're too wide to answer well. The best questions to ask an astrologer about your career focus on <strong>timing</strong>, <strong>direction</strong> or a <strong>problem that keeps coming back</strong>.\n\nTake someone who has reached the final interview round three times without an offer. Asking “Will I ever get a job?” wastes the session. Asking why those final rounds keep falling through goes straight to the issue.",
                'left_label' => 'Vague',
                'left_text' => '“Will I ever get a job?”',
                'right_label' => 'Sharp',
                'right_text' => "“I've reached the final round three times with no offer. Why do those rounds keep falling through?”",
            ]],
            ['numbered_cards', [
                'heading' => 'What makes a career question sharp?',
                'nav_label' => 'What makes a question sharp',
                'intro' => 'Several loose questions produce generic answers. A sharp question has three parts:',
                'items' => [
                    ['title' => 'One situation', 'text' => "A real circumstance you're in now, not your whole career."],
                    ['title' => 'One decision or pattern', 'text' => "The choice you're weighing, or the thing that keeps repeating."],
                    ['title' => 'Your role in it', 'text' => 'Where you stand, so the answer is about you.'],
                ],
            ]],
            ['grouped_list', [
                'heading' => '12 career questions you can ask an astrologer',
                'nav_label' => '12 example questions',
                'intro' => 'Use these as starting points and rewrite them with the details of your own situation.',
                'groups' => [
                    ['icon' => '🎯', 'title' => 'What can job seekers ask?', 'items' => "Why do my interviews keep ending without an offer?\nWhat is holding back the job I've worked toward for so long?\nWhich kind of role fits me at this stage of life?"],
                    ['icon' => '🔄', 'title' => 'What can job changers ask?', 'items' => "Is my urge to quit really about this job, or something else?\nWill this new offer give me the growth I'm after?\nWhy do the same workplace problems follow me after every switch?"],
                    ['icon' => '🎓', 'title' => 'What can students ask?', 'items' => "Which field suits me, and why do I keep doubting my choice?\nWhy am I struggling with subjects I chose myself?\nShould I aim for a government job or the private sector?"],
                    ['icon' => '💼', 'title' => 'What can business owners ask?', 'items' => "Why does my business slow down whenever I try to expand?\nIs this the right person to partner with?\nShould I launch a new line, or stabilise what I already have?"],
                ],
                'numbering' => 'continuous',
                'tip' => '<strong>Notice the “why”.</strong> Questions that start with “why” point to causes, and causes are where real clarity comes from.',
            ]],
            ['diagram', [
                'heading' => 'Why does every career question lead back to a root cause?',
                'nav_label' => 'Why it leads to a root cause',
                'intro' => 'Problems that look unrelated are often one pattern appearing in different places. Fix only the surface (a new job, a new strategy) and the pattern tends to return, because the cause underneath was never addressed.',
                'problems' => "No offers after final rounds\nSame conflicts at every job\nGrowth stalls at expansion\nConstant self-doubt",
                'root' => 'ROOT CAUSE',
                'outro' => "The root is hardest to see while you're living inside the pattern. That outside view is where a career reading helps.",
            ]],
            ['dos_donts', [
                'heading' => 'What can a job astrologer actually help you see?',
                'nav_label' => 'What a reading can help you see',
                'intro' => "Honest expectations make for a better session. Here's what a reading can and can't offer:",
                'yes_title' => 'What you can expect',
                'yes_items' => "A clearer view of the pattern you keep running into\nWhy a particular decision feels so heavy\nBlind spots you can't see from where you stand",
                'no_title' => "What isn't promised",
                'no_items' => "A guaranteed job offer\nFixed joining dates or salary figures\nDecisions made on your behalf",
            ]],
            ['table', [
                'heading' => 'How do astrologers predict a career?',
                'nav_label' => 'How career prediction works',
                'intro' => 'Traditional career astrology reads a birth chart to forecast events. The energy-based approach used here works differently: it aims for clarity on patterns and decisions instead of fixed predictions.',
                'caption' => 'Traditional birth-chart reading vs. energy-based Prashnavali reading',
                'columns' => 'Aspect | Birth-chart method | Energy-based (Prashnavali)',
                'rows' => "Starting point | Birth date, time and place | Your question\nDetails needed | Exact birth details | None\nFocus | Forecasting events | Root causes and decisions\nDates and salary figures | Often attempted | Not promised",
            ]],
            ['steps', [
                'heading' => 'How does a career astrologer use Prashnavali?',
                'nav_label' => 'How Prashnavali is used',
                'intro' => 'In a Prashnavali session, your question is the starting point. Nothing has to be calculated in advance.',
                'items' => [
                    ['title' => 'Bring your question', 'text' => 'One real situation, put into one honest question.'],
                    ['title' => 'Energy reading', 'text' => 'The reading starts from the question itself.'],
                    ['title' => 'Your past in context', 'text' => 'Relevant history is considered alongside it.'],
                    ['title' => 'Clarity on the root', 'text' => 'The 30-minute session is built around your question.'],
                ],
            ]],
            ['author_box', [
                'heading' => 'Who is Astro Chaitanya?',
                'nav_label' => 'Who is Astro Chaitanya',
                'text' => 'Astro Chaitanya is an energy-based astrologer from India and a former Product Manager in the pharmaceutical industry. He offers guidance on career and professional growth, <a href="' . self::SITE . '/business-with-energy-based-strategies/">business growth</a>, financial clarity, and love and marriage, by phone or video for clients in India and abroad.',
                'stats' => [
                    ['value' => '12+', 'label' => 'Years full-time practice'],
                    ['value' => '6,000+', 'label' => 'Consultations'],
                    ['value' => '30 min', 'label' => 'Online sessions'],
                ],
                'note' => 'Figures are self-reported. Read client experiences on the <a href="' . self::SITE . '/testimonials/">testimonials page</a>.',
            ]],
            ['faq', [
                'heading' => 'Career astrologer FAQs',
                'nav_label' => 'FAQs',
                'items' => [
                    ['question' => 'Do I need my birth details for a career reading?', 'answer' => "No. A Prashnavali reading starts from your question, so you don't need a birth chart, birth date or birth time."],
                    ['question' => 'Can I ask more than one question in a session?', 'answer' => 'Yes, but one main question works best in a 30-minute session. A single sharp question gets a deeper answer than several vague ones.'],
                    ['question' => "Will a career astrologer tell me exactly when I'll get a job?", 'answer' => 'No fixed joining dates or salary figures are given. The session focuses on the patterns and decisions shaping your career.'],
                    ['question' => "What if I don't know what to ask?", 'answer' => 'Describe the work situation that bothers you most in one sentence, then narrow it to one decision or one repeating pattern.'],
                    ['question' => 'Can students and business owners book a career session?', 'answer' => 'Yes. Sessions are open to students choosing a path, working professionals and business owners.'],
                    ['question' => 'How are career astrology sessions held?', 'answer' => 'Sessions are 30 minutes long and held online by phone or video, for clients in India and abroad.'],
                    ['question' => 'Does a career reading replace professional advice?', 'answer' => 'No. A reading does not replace professional career counselling or qualified financial advice.'],
                ],
            ]],
            ['link_cards', [
                'heading' => 'Related reading',
                'items' => [
                    ['title' => 'Career Astrologer in India', 'text' => "How career sessions work and who they're for.", 'url' => self::SITE . '/career-astrologer-in-india/'],
                    ['title' => 'Business Consulting', 'text' => 'Energy-based strategies for business growth.', 'url' => self::SITE . '/business-with-energy-based-strategies/'],
                    ['title' => 'Career Growth Yantra', 'text' => 'An energy product for career focus.', 'url' => $country->url('store/p/career-growth-yantra')],
                ],
            ]],
            ['cta', [
                'heading' => 'Ready to ask your one sharp question?',
                'text' => 'Bring one real situation and one honest question. The reading works from what you actually bring.',
                'buttons' => [
                    ['label' => 'Book your career session', 'url' => $booking, 'style' => 'gold'],
                    ['label' => 'Book on WhatsApp', 'url' => 'https://wa.me/916366282505', 'style' => 'whatsapp'],
                    ['label' => 'Call +91-6366282505', 'url' => 'tel:+916366282505', 'style' => 'outline'],
                ],
                'disclaimer' => 'Sessions offer reflective guidance and are not a substitute for professional career counselling, financial, legal or medical advice.',
            ]],
        ];
    }
}
