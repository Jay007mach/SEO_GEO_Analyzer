/*
--------------------------------------------------
charts.js — Chart.js Doughnut Ring Rendering v3
Editorial Theme Colors
--------------------------------------------------
*/

/**
 * Render all 6 score ring charts using Chart.js.
 * @param {object} scores - The scores object from the API response
 */
function renderScoreRings(scores) {

    if (!scores) return;

    // Editorial color palette
    const colorMap = {
        overall:        gradeColor(scores.overall ? scores.overall.grade : 'F'),
        seo:            '#D97756', // --clr-seo
        geo:            '#8B7355', // --clr-geo
        security:       '#C4553A', // --clr-sec
        accessibility:  '#5B8C5A', // --clr-acc
        best_practices: '#9A7B4F'  // --clr-bp
    };

    const categories = ['overall', 'seo', 'geo', 'security', 'accessibility', 'best_practices'];

    categories.forEach(cat => {

        // Null guard: canvas may not exist if tab isn't rendered
        const canvas = document.getElementById('chart-' + cat);
        if (!canvas) return;

        if (!scores[cat]) return;

        const scoreNumEl  = document.getElementById('score-' + cat + '-num');
        const scoreGradeEl = document.getElementById('score-' + cat + '-grade');

        const score = scores[cat].score;
        const grade = scores[cat].grade;
        const color = colorMap[cat];

        // Create chart
        new Chart(canvas, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [score, 100 - score],
                    backgroundColor: [color, '#E7E0D5'], // Track is warm tan (--border)
                    borderWidth: 0,
                    hoverOffset: 0
                }]
            },
            options: {
                cutout: '84%',
                responsive: false,
                animation: {
                    animateRotate: true,
                    duration: 1200,
                    easing: 'easeOutQuart'
                },
                plugins: {
                    legend:  { display: false },
                    tooltip: { enabled: false }
                }
            }
        });

        // Set score number
        if (scoreNumEl) {
            scoreNumEl.textContent = score;
            scoreNumEl.style.color = color;
        }

        // Set grade below number
        if (scoreGradeEl) {
            scoreGradeEl.textContent = grade;
        }

    });

}

/**
 * Get color based on letter grade.
 * A = Sage, B = Coral, C = Amber, D = Orange, F = Terra-cotta
 */
function gradeColor(grade) {

    switch (grade) {
        case 'A': return '#5B8C5A'; // Sage
        case 'B': return '#D97756'; // Coral
        case 'C': return '#9A7B4F'; // Amber/Bronze
        case 'D': return '#C4723A'; // Orange-ish
        case 'F': return '#C4553A'; // Terra-cotta
        default:  return '#A8A29E'; // Faint gray
    }

}
