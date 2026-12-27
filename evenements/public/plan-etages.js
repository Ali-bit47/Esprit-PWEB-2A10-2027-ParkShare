// Plan de parking : passer d’un étage à l’autre sans recharger, avec un glissement vertical.
// Partagé par la page Parking et par l’aperçu du plan dans le formulaire d’événement.
function brancherEtages(plan, auChangement = () => {}) {
    const panneaux = [...plan.querySelectorAll('[data-plan-etage]')];
    const boutons = [...plan.querySelectorAll('[data-etage]')];
    let actuel = panneaux.findIndex(panneau => !panneau.hidden);

    function montrer(etage) {
        if (etage === actuel) return;
        const ancien = panneaux[actuel], nouveau = panneaux[etage], monte = etage > actuel;
        for (const panneau of panneaux) {
            panneau.getAnimations().forEach(animation => animation.cancel());
            panneau.classList.remove('sortant');
            panneau.hidden = panneau !== nouveau;
        }
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const options = {duration:420, easing:'cubic-bezier(.22,.8,.3,1)'};
            const loin = monte ? 100 : -100;
            ancien.hidden = false;
            ancien.classList.add('sortant');
            ancien.animate({transform:['none', `translateY(${loin}%)`], opacity:[1, 0]}, options).finished.then(() => {
                ancien.classList.remove('sortant');
                ancien.hidden = true;
            }, () => {});
            nouveau.animate({transform:[`translateY(${-loin}%)`, 'none'], opacity:[0, 1]}, options);
        }
        actuel = etage;
        for (const bouton of boutons) {
            if (Number(bouton.dataset.etage) !== etage) {
                bouton.removeAttribute('aria-current');
                continue;
            }
            bouton.setAttribute('aria-current', 'true');
            plan.querySelector('[data-resume-etage]').textContent = bouton.dataset.resume;
            plan.querySelector('[data-nom-etage]').textContent = bouton.querySelector('strong').textContent;
        }
        auChangement(etage);
    }

    for (const bouton of boutons) {
        bouton.addEventListener('click', evenement => {
            if (evenement.ctrlKey || evenement.metaKey || evenement.shiftKey) return;
            evenement.preventDefault();
            montrer(Number(bouton.dataset.etage));
        });
    }
}
