// Download 11 gambar skill yang tertimpa saat scraping.
// Jalankan: node download-missing.js   (butuh Node 14+, tanpa dependency)
// Hasil masuk ke ./img/skills/<hero>/..., bisa langsung digabung dengan folder img di zip.
const fs = require('fs');
const path = require('path');
const https = require('https');

const TASKS = [
  {
    "path": "img/skills/beatrix/skill-1-mechanical-genius-2010500.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_1a7e0cc6769d764c3b40a02247f0f7c3.png"
  },
  {
    "path": "img/skills/beatrix/skill-1-mechanical-genius-2010501.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_a679bfbc5660f8d0a99c60c30a8a8b97.png"
  },
  {
    "path": "img/skills/beatrix/skill-1-mechanical-genius-2010502.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_e7d8fd33d2b89799aa46629090802b70.png"
  },
  {
    "path": "img/skills/kagura/skill-2-seimei-umbrella-open-2511.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_8df435b74a7fcd429e89dd381e5ea452.png"
  },
  {
    "path": "img/skills/kagura/skill-3-rasho-umbrella-flee-2521.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_210c67437a6d0722052086bfcca1e20d.png"
  },
  {
    "path": "img/skills/kagura/skill-4-yin-yang-overturn-2531.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_0329949e3af570f3c65b46f1d12bf637.png"
  },
  {
    "path": "img/skills/lukas/skill-2-flash-combo-2012710.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_31b3aadc6fbf508e4782bc8c36df3008.png"
  },
  {
    "path": "img/skills/lukas/skill-3-flash-step-2012720.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_c9cc9b1c2e6b95fcef9a4fb7e0c0523a.png"
  },
  {
    "path": "img/skills/popol-and-kupa/skill-2-bite-em-kupa-9413.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_ca94a1f265c0647d6006fad24b2d60d1.png"
  },
  {
    "path": "img/skills/popol-and-kupa/skill-3-kupa-help-9423.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_ce9a13fd6691b1eb1fe4a14eca1a615a.png"
  },
  {
    "path": "img/skills/yin/skill-3-instant-blast-2011320.png",
    "url": "https://akmweb.youngjoygame.com/web/svnres/img/test/homepage_2_2_16_1235_1/100_bd208d41c28fbdc474d8381a52a5048b.png"
  }
];

function download(url, dest, redirects = 5) {
  return new Promise((resolve, reject) => {
    https.get(url, (res) => {
      if ([301, 302, 303, 307, 308].includes(res.statusCode) && res.headers.location && redirects > 0) {
        res.resume();
        return resolve(download(res.headers.location, dest, redirects - 1));
      }
      if (res.statusCode !== 200) {
        res.resume();
        return reject(new Error('HTTP ' + res.statusCode));
      }
      fs.mkdirSync(path.dirname(dest), { recursive: true });
      const file = fs.createWriteStream(dest);
      res.pipe(file);
      file.on('finish', () => file.close(resolve));
      file.on('error', reject);
    }).on('error', reject);
  });
}

(async () => {
  let ok = 0;
  for (const t of TASKS) {
    try {
      await download(t.url, t.path);
      console.log('OK   ' + t.path);
      ok++;
    } catch (e) {
      console.error('GAGAL ' + t.path + ' -> ' + e.message);
    }
  }
  console.log('\nSelesai: ' + ok + '/' + TASKS.length + ' gambar.');
})();
