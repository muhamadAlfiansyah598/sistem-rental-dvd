<?php
// Admin footer partial - closes layout and adds scripts
?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add subtle animations on page load unless user prefers reduced motion
        document.addEventListener('DOMContentLoaded', function(){
            if(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches){
                return; // don't animate
            }
            var main = document.querySelector('main.content');
            if(main) main.classList.add('page-fade-in');
            // animate stat cards sequentially
            var cards = document.querySelectorAll('.stat-card');
            cards.forEach(function(c, i){
                c.style.animationDelay = (i * 0.06) + 's';
                c.classList.add('animate-pop');
            });
        });
    </script>
</body>
</html>