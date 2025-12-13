document.addEventListener("DOMContentLoaded", function () {
    
    //namespace + route
    const endpoint = "/wp-json/cfp-data/v1/submissions";
    const canvas = document.getElementById('chart-wrapper');
    const overlay = document.querySelector('.cfp-chart-overlay');

    fetch(endpoint)
      .then(response => response.json())
      .then(apiData => {

        if (!canvas) {
          console.warn('myChart canvas not found');
          return;
        }
        const ctx = canvas.getContext('2d');

        const hasData = apiData &&
                Array.isArray(apiData.formid) &&
                apiData.formid.length > 0 &&
                Array.isArray(apiData.submissions) &&
                apiData.submissions.length > 0;
        // If no data, add blur class and show overlay
        if (!hasData) {
                canvas.classList.add('cfp-chart-blur');
                overlay?.classList.add('active');
                return;
        }
        // If Data exists → show chart
        canvas.classList.remove('cfp-chart-blur');
        overlay?.classList.remove('active');
        new Chart(ctx, {
          type: 'bar',
          data: {
            labels: apiData.formid,
            datasets: [{
              label: 'Total Submissions based on Forms',
              data: apiData.submissions,
              borderWidth: 1
            }]
          },
          options: {
            scales: {
              y: {
                beginAtZero: true
              }
            }
          }
        });

      })
      .catch(error => {
            // API error → blur + show message
            canvas.classList.add('cfp-chart-blur');
            overlay?.classList.add('active');
            console.error('API Error:', error);
        });
});

