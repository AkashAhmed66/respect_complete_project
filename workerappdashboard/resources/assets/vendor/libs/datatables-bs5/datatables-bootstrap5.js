import JSZip from 'jszip';
import pdfMake from 'pdfmake';
import 'pdfmake/build/vfs_fonts';
import 'datatables.net-bs5';
import 'datatables.net-fixedcolumns-bs5';
import 'datatables.net-fixedheader-bs5';
import 'datatables.net-select-bs5';
import 'datatables.net-buttons';
import 'datatables.net-buttons-bs5';
import 'datatables.net-buttons/js/buttons.html5';
import 'datatables.net-buttons/js/buttons.print';
import 'datatables.net-responsive';
import 'datatables.net-responsive-bs5';
import 'datatables.net-rowgroup-bs5';
import Checkbox from 'jquery-datatables-checkboxes';

// This solution related to font issues with pdfMake
pdfMake.fonts = {
  Roboto: {
    normal: 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.66/fonts/Roboto/Roboto-Regular.ttf',
    bold: 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.66/fonts/Roboto/Roboto-Medium.ttf',
    italics: 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.66/fonts/Roboto/Roboto-Italic.ttf',
    bolditalics: 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.66/fonts/Roboto/Roboto-MediumItalic.ttf'
  },
  // Roboto has no Bengali glyphs, so Bengali runs use this font (see customize below)
  NotoSansBengali: {
    normal: window.location.origin + '/fonts/NotoSansBengali-Regular.ttf',
    bold: window.location.origin + '/fonts/NotoSansBengali-Bold.ttf',
    italics: window.location.origin + '/fonts/NotoSansBengali-Regular.ttf',
    bolditalics: window.location.origin + '/fonts/NotoSansBengali-Bold.ttf'
  }
};

// pdfMake cannot fall back per glyph, so split text into Bengali and other runs
const bengaliRun = /[\u0980-\u09FF\u200C\u200D]+(?:[ ]+[\u0980-\u09FF\u200C\u200D]+)*/g;
const useBengaliFont = node => {
  if (Array.isArray(node)) return node.forEach(useBengaliFont);
  if (!node || typeof node !== 'object' || node.font === 'NotoSansBengali') return;
  if (typeof node.text === 'string' && /[\u0980-\u09FF]/.test(node.text)) {
    const runs = [];
    let last = 0;
    for (const match of node.text.matchAll(bengaliRun)) {
      if (match.index > last) runs.push({ text: node.text.slice(last, match.index) });
      runs.push({ text: match[0], font: 'NotoSansBengali' });
      last = match.index + match[0].length;
    }
    if (last < node.text.length) runs.push({ text: node.text.slice(last) });
    node.text = runs;
  }
  Object.values(node).forEach(useBengaliFont);
};
// `preTitle` (optional button option) adds a centred line above the PDF title
$.fn.dataTable.ext.buttons.pdfHtml5.customize = (doc, config) => {
  if (config.preTitle) {
    doc.content.unshift({ text: config.preTitle, fontSize: 16, bold: true, alignment: 'center', margin: [0, 0, 0, 4] });
  }
  useBengaliFont(doc);
};
$.fn.dataTable.ext.Checkbox = Checkbox(window, $);
$.fn.dataTable.ext.buttons.pdfMake = pdfMake;
window.JSZip = JSZip;
