<?php
/*
 * Filename: creatorPages/isaacW.php
 *
 * Creator page for Isaac Widders.
 * Public on purpose (no require_login) so recruiters can open the link.
 * Static content only: this page itself makes no database calls.
 */

include '../includes/layout/navbar.php';
?>

<link rel="stylesheet" href="../includes/css/style.css?v=2">
<link rel="stylesheet" href="../includes/css/creator.css?v=2">

<main class="creator-page">

    <!-- Intro -->
    <section class="creator-intro">
        <img class="creator-photo"
             src="../includes/images/Widders_Isaac.jpg"
             alt="Portrait of Isaac Widders">

        <div class="creator-intro__text">
            <h1>Isaac Widders</h1>
            <p class="creator-role">
                Hardware and front-end developer on ECLightboard: LED board, Create tab, and site layout.
            </p>
            <p>
                I'm a sophomore Computer Science major with a concentration in
                Software Development and a minor in Business Administration. On this
                project I worked on both the website and the physical board. My main
                contributions were the LED board enclosure, the Create tab, the shared navbar and footer.
            </p>

            <div class="creator-links">
                <a class="creator-btn creator-btn--primary"
                   href="https://isaacwidders.github.io/"
                   target="_blank" rel="noopener noreferrer">Portfolio Website</a>
                <a class="creator-btn"
                   href="https://www.linkedin.com/in/isaacwidders/"
                   target="_blank" rel="noopener noreferrer">LinkedIn</a>
                <a class="creator-btn"
                   href="https://github.com/isaacwidders"
                   target="_blank" rel="noopener noreferrer">GitHub</a>
            </div>
        </div>
    </section>

    <!-- What I built -->
    <section class="creator-section">
        <h2>What I built</h2>
        <div class="creator-grid">

            <article class="creator-card creator-card--wide">
                <h3>LED Board Enclosure</h3>
                <p>
                    The LED Board was the physical part of the project, so it needed
                    a well-built and appealing enclosure. It runs from a single power
                    input and is easily repairable by design.
                </p>
                <p class="creator-tags">LED board · Enclosure · Assembly</p>
            </article>

            <article class="creator-card">
                <h3>Create tab</h3>
                <p>
                    The Create tab is an image creator for the board. It also has different tools for drawing.
                </p>
                <p class="creator-tags">JavaScript · CSS · PHP</p>
            </article>

        </div>
    </section>

    <!-- Design -->
    <section class="creator-section">
        <h2>Hardware choices</h2>
        <ul class="creator-list">
            <li>Different plexiglass options to be able to block light.</li>
            <li>Plexiglass slide for easy swap.</li>
            <li>Resoldered and remounted LED panels for long-term use.</li>
        </ul>
    </section>

    <!-- Skills -->
    <section class="creator-section">
        <h2>Skills used</h2>
        <ul class="creator-chips">
            <li>HTML</li>
            <li>CSS</li>
            <li>JavaScript</li>
            <li>PHP</li>
            <li>LED hardware</li>
            <li>Git</li>
        </ul>
    </section>

    <!-- Team -->
    <section class="creator-section creator-team">
        <p>
            Built with <a href="/ec_lightboard/web/creatorPages/scottD.php">Scott D.</a>
            and <a href="/ec_lightboard/web/creatorPages/samV.php">Sam V.</a>
            &nbsp;|&nbsp;
            <a href="/ec_lightboard/web/about.php">About the project</a>
        </p>
    </section>

</main>

<?php
include '../includes/layout/footer.php';
?>
