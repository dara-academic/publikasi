/* Video YouTube ringan: yang dimuat lebih dulu hanya gambar pratinjau.
   Pemutar (iframe youtube-nocookie) baru dipasang setelah tombol diklik,
   sehingga halaman tidak memuat skrip YouTube dan tidak memasang kuki
   sebelum pengunjung memilih menonton. Pemakaian:
   <div class="video-yt" data-yt="ID_VIDEO" data-judul="Judul">...</div> */
(function () {
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('.video-yt-putar') : null;
    if (!t) return;
    var w = t.closest('.video-yt');
    var id = (w.getAttribute('data-yt') || '').replace(/[^A-Za-z0-9_-]/g, '');
    if (!id) return;
    var f = document.createElement('iframe');
    f.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0';
    f.title = w.getAttribute('data-judul') || 'Video';
    f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    f.referrerPolicy = 'strict-origin-when-cross-origin';
    f.allowFullscreen = true;
    w.innerHTML = '';
    w.appendChild(f);
    w.classList.add('jalan');
    f.focus();
  });
})();
