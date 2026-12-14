/* ------------------------------------------------------------
   ۱) هدر (Header)
   ------------------------------------------------------------ */
const headerHTML = `
  <header class="header">
    <div class="container nav">

      <h1 class="logo">FILM<span>BOX</span></h1>

      <nav>
        <a href="#">خانه</a>
        <a href="#movies">فیلم‌ها</a>
        <a href="#">دسته‌بندی</a>
        <a href="#">درباره ما</a>
      </nav>

      <div class="search">
        <input type="text" placeholder="جستجوی فیلم...">
        <button>جستجو</button>
      </div>

    </div>
  </header>
`;


/* ------------------------------------------------------------
   ۲) فوتر (Footer)
   ------------------------------------------------------------ */
const footerHTML = `
  <footer class="footer">
    <h2>FILMBOX</h2>

    <p>
      دنیای فیلم و سینما را با ما تجربه کنید.
    </p>

    <div class="footer-links">
      <a href="#">خانه</a>
      <a href="#">فیلم‌ها</a>
      <a href="#">تماس با ما</a>
      <a href="#">درباره ما</a>
    </div>

    <p class="copyright">
      © 2026 FILMBOX - تمامی حقوق محفوظ است.
    </p>
  </footer>
`;



const headerEl = document.getElementById('header');
const footerEl = document.getElementById('footer');

if (headerEl) {
  headerEl.innerHTML = headerHTML;
}
if (footerEl) {
  footerEl.innerHTML = footerHTML;
}