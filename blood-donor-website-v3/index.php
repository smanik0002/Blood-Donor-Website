<?php require 'includes/functions.php'; page_start('All About Blood', 'index.php'); ?>
<section class="hero"><div class="wrap split">
  <div>
    <h1>Know your blood. Give blood. Save a life.</h1>
    <p>Learn how blood works, find out who can receive from whom, and reach willing donors when someone needs help.</p>
    <p><a class="btn light" href="search.php">Find blood</a> <a class="btn outline" href="donors.php">See donors</a></p>
  </div>
  <img src="assets/hero.svg" alt="A large drop of blood with a heartbeat line" width="360" height="360">
</div></section>

<section class="wrap">
  <h2>What is blood?</h2>
  <p>Blood is the liquid that travels through the heart and blood vessels. It carries oxygen and food to the body, removes waste, fights infection and helps keep body temperature steady. An adult has roughly 4.5 to 5.5 litres of it.</p>
  <img class="figure" src="assets/components.svg" alt="Blood is about 55% plasma and 45% cells; most cells are red cells, with a small share of white cells and platelets" width="900" height="230">
  <div class="grid">
    <article><h3>Red blood cells</h3><p>They contain haemoglobin, which carries oxygen from the lungs to the body. They live for about 120 days.</p></article>
    <article><h3>White blood cells</h3><p>They are the body's defence against germs and disease.</p></article>
    <article><h3>Platelets</h3><p>Small cell pieces that stick together to stop bleeding.</p></article>
    <article><h3>Plasma</h3><p>The yellowish liquid, mostly water, that carries cells, proteins, salts and nutrients.</p></article>
  </div>
</section>

<section class="band"><div class="wrap">
  <h2>Blood groups</h2>
  <p>Your group depends on markers on your red cells: A and B (the ABO system) and the Rh factor (positive or negative). A blood test tells you your group.</p>
  <div class="table"><table>
    <thead><tr><th>Blood group</th><th>Can give red cells to</th><th>Can receive red cells from</th></tr></thead>
    <tbody>
      <tr><th>O−</th><td>All groups</td><td>O−</td></tr>
      <tr><th>O+</th><td>O+, A+, B+, AB+</td><td>O+, O−</td></tr>
      <tr><th>A−</th><td>A−, A+, AB−, AB+</td><td>A−, O−</td></tr>
      <tr><th>A+</th><td>A+, AB+</td><td>A+, A−, O+, O−</td></tr>
      <tr><th>B−</th><td>B−, B+, AB−, AB+</td><td>B−, O−</td></tr>
      <tr><th>B+</th><td>B+, AB+</td><td>B+, B−, O+, O−</td></tr>
      <tr><th>AB−</th><td>AB−, AB+</td><td>AB−, A−, B−, O−</td></tr>
      <tr><th>AB+</th><td>AB+</td><td>All groups</td></tr>
    </tbody>
  </table></div>
  <p class="small">This table is for red cells only. Plasma follows different rules. A hospital must always test and cross-match before any transfusion.</p>
</div></section>

<section class="wrap">
  <h2>Donating blood</h2>
  <img class="figure" src="assets/steps.svg" alt="Four steps of donation: register, health check, donate, rest" width="900" height="200">
  <div class="grid">
    <article><h3>Who can usually donate</h3><ul>
      <li>Age about 18 to 60 or 65</li><li>Weight at least 45 to 50 kg</li><li>Healthy on the day, with enough haemoglobin</li></ul></article>
    <article><h3>Wait or ask first if you</h3><ul>
      <li>Have a fever or infection</li><li>Are pregnant, breastfeeding or recently gave birth</li><li>Recently had surgery, a tattoo or a transfusion</li><li>Take medicine or have a long-term illness</li></ul></article>
    <article><h3>Before and after</h3><ul>
      <li>Eat a meal and drink water beforehand</li><li>Sleep well the night before</li><li>Rest a little and drink fluids afterwards</li><li>Avoid heavy lifting that day</li></ul></article>
    <article><h3>How often</h3><p>For whole blood, many services ask men to wait at least 3 months and women at least 4 months between donations.</p></article>
  </div>
  <p class="small">Rules differ between countries and blood banks. The staff at the blood bank make the final decision.</p>
</section>

<section class="band"><div class="wrap">
  <h2>When is blood needed?</h2>
  <p>Blood is needed after accidents, during surgery and childbirth, for severe anaemia, and for people with thalassaemia or cancer who may need it many times. Blood cannot be made in a factory, so patients depend on donors.</p>
  <p><a class="btn" href="search.php">Search for a donor</a></p>
</div></section>
<?php page_end(); ?>
