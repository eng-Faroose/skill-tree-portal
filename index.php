<?php // Owner: Mohammad Ahmed (branch: student-pages)

/*
 * index.php
 * -----------------------------------------------------------------------------
 * Public landing page. Visitors see what SkillTree is and can log in or
 * register. Anyone who is already logged in goes straight to the dashboard.
 *
 * The tree in the hero is a small hand-written EXAMPLE (static HTML), so this
 * page needs no database query and works for guests.
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/tree.php';   // for st_status_icon()

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Welcome';
require __DIR__ . '/includes/header.php';
?>

<div class="st-shell st-landing">

    <!-- Hero: message on the left, example tree on the right -->
    <section class="st-hero">
        <div class="st-hero__text">
            <p class="st-kicker"><span class="st-badge">1</span> University learning portal</p>
            <h1 class="st-title st-title--xl">SkillTree</h1>
            <p class="st-lead">Your semester, mapped as a learning journey.</p>
            <p class="st-muted">
                See every lesson, assignment and quiz of your semester as one tree.
                Know what you have finished, what you can start now, and what each
                skill unlocks.
            </p>
            <div class="st-actions">
                <a class="st-btn st-btn--primary" href="register.php">Create an account</a>
                <a class="st-btn st-btn--outline" href="login.php">Log in</a>
            </div>
        </div>

        <!-- Example branch (decoration only, not clickable) -->
        <figure class="st-hero__tree st-preview" aria-label="Example skill tree: HTML leads to CSS, then JavaScript, which unlocks the DOM and Events skills and then a final project.">
            <div class="st-course" aria-hidden="true">
                <div class="st-course__head">
                    <p class="st-course__title mb-0">Web Development</p>
                </div>

                <div class="st-level">
                    <div class="st-node st-node--completed flex flex-col justify-center">
                        <span class="st-node__title"><?= st_status_icon('completed') ?> HTML Fundamentals</span>
                        <span class="st-node__meta">Completed · Lesson</span>
                    </div>
                </div>
                <div class="st-level">
                    <div class="st-node st-node--available flex flex-col justify-center">
                        <span class="st-node__title">CSS Fundamentals</span>
                        <span class="st-node__meta">Available · Lesson</span>
                    </div>
                </div>
                <div class="st-level">
                    <div class="st-node st-node--upcoming flex flex-col justify-center">
                        <span class="st-node__title">JavaScript Fundamentals</span>
                        <span class="st-node__meta">Up next · Lesson</span>
                    </div>
                </div>
                <div class="st-level">
                    <div class="st-node st-node--locked flex flex-col justify-center">
                        <span class="st-node__title"><?= st_status_icon('locked') ?> DOM Manipulation</span>
                        <span class="st-node__meta">Locked · Assignment</span>
                    </div>
                    <div class="st-node st-node--locked flex flex-col justify-center">
                        <span class="st-node__title"><?= st_status_icon('locked') ?> JavaScript Events</span>
                        <span class="st-node__meta">Locked · Assessment</span>
                    </div>
                </div>
                <div class="st-level">
                    <div class="st-node st-node--locked flex flex-col justify-center">
                        <span class="st-node__title"><?= st_status_icon('locked') ?> Interactive Project</span>
                        <span class="st-node__meta">Locked · Research</span>
                    </div>
                </div>
            </div>
        </figure>
    </section>

    <!-- How it works -->
    <section aria-labelledby="how-title">
        <h2 class="st-section-title" id="how-title">How it works</h2>
        <div class="st-steps">
            <article class="st-card">
                <p class="st-kicker"><span class="st-badge">1</span> Pick a semester</p>
                <p class="mb-0">One tree per semester. Each course is its own branch, so everything you study this term sits in one place.</p>
            </article>
            <article class="st-card">
                <p class="st-kicker"><span class="st-badge">2</span> Choose what to do</p>
                <p class="mb-0">Open any skill that is available. Each one has instructions, videos and links to read or watch.</p>
            </article>
            <article class="st-card">
                <p class="st-kicker"><span class="st-badge">3</span> Mark it complete</p>
                <p class="mb-0">Finishing a skill unlocks the next ones. Your progress is saved to your account.</p>
            </article>
        </div>
    </section>

    <!-- The four states -->
    <section class="mt-4" aria-labelledby="states-title">
        <h2 class="st-section-title" id="states-title">Four states, always clear</h2>
        <ul class="st-legend st-legend--wide">
            <li><span class="st-swatch st-swatch--completed"></span> Completed: you finished it</li>
            <li><span class="st-swatch st-swatch--available"></span> Available: you can start now</li>
            <li><span class="st-swatch st-swatch--upcoming"></span> Up next: one step away</li>
            <li><span class="st-swatch st-swatch--locked"></span> Locked: finish the prerequisites first</li>
        </ul>
    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>