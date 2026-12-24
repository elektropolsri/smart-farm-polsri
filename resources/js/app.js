import "./bootstrap";

import Alpine from "alpinejs";
import persist from "@alpinejs/persist";
import collapse from '@alpinejs/collapse';
import Chart from "chart.js/auto";

// Library untuk ekspor PDF
import { jsPDF } from "jspdf";
import { autoTable } from "jspdf-autotable";

// Menghubungkan library dengan halaman Blade
window.Chart = Chart;
window.jsPDF = jsPDF;
window.autoTable = autoTable;

Alpine.plugin(persist);
Alpine.plugin(collapse);
window.Alpine = Alpine;

Alpine.start();
