import Chart from "chart.js/auto";

const canvas = document.getElementById("revenueChart");

if (canvas) {
  const labels = JSON.parse(canvas.dataset.labels || "[]");
  const values = JSON.parse(canvas.dataset.values || "[]");

  const formatRupiah = (value) => {
    return new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0,
    }).format(value);
  };

  // Warna teks mengikuti tema (mode gelap/terang)
  const textColor = () => getComputedStyle(document.documentElement).getPropertyValue("--color-slate-500").trim() || "#64748b";
  Chart.defaults.color = textColor();

  const chart = new Chart(canvas, {
    type: "line",

    data: {
      labels,

      datasets: [
        {
          label: "Pendapatan",
          data: values,

          borderColor: "#112338",
          backgroundColor: "rgba(224, 163, 26, 0.12)",

          borderWidth: 3,
          pointRadius: 4,
          pointHoverRadius: 6,

          pointBackgroundColor: "#b8372a",
          tension: 0.35,
          fill: true,
        },
      ],
    },

    options: {
      responsive: true,
      maintainAspectRatio: false,

      interaction: {
        intersect: false,
        mode: "index",
      },

      plugins: {
        legend: {
          display: false,
        },

        tooltip: {
          callbacks: {
            label: (context) => {
              return " " + formatRupiah(context.raw);
            },
          },
        },
      },

      scales: {
        y: {
          beginAtZero: true,

          ticks: {
            callback: (value) => {
              return formatRupiah(value);
            },
          },

          grid: {
            color: "rgba(148, 163, 184, 0.15)",
          },
        },

        x: {
          grid: {
            display: false,
          },
        },
      },
    },
  });
}
