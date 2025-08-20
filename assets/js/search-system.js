// Système de recherche avec suggestions
class SearchSystem {
    constructor() {
        this.initNavbarSearch();
        this.initPageSearch();
    }

    initNavbarSearch() {
        const navbarSearch = document.getElementById('navbar-search');
        const navbarSuggestions = document.getElementById('navbar-suggestions');
        
        if (navbarSearch && navbarSuggestions) {
            this.setupSearchInput(navbarSearch, navbarSuggestions, 'navbar');
        }
    }

    initPageSearch() {
        const pageSearch = document.getElementById('search-input');
        const pageSuggestions = document.getElementById('suggestions-dropdown');
        
        if (pageSearch && pageSuggestions) {
            this.setupSearchInput(pageSearch, pageSuggestions, 'page');
        }
    }

    setupSearchInput(searchInput, suggestionsContainer, context) {
        let debounceTimer;

        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();
            
            clearTimeout(debounceTimer);
            
            if (query.length < 2) {
                this.hideSuggestions(suggestionsContainer);
                return;
            }
            
            debounceTimer = setTimeout(() => {
                this.fetchSuggestions(query, suggestionsContainer, context);
            }, 300);
        });

        // Gestion du clavier
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.hideSuggestions(suggestionsContainer);
                searchInput.blur();
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                this.navigateSuggestions(suggestionsContainer, e.key === 'ArrowDown');
            } else if (e.key === 'Enter') {
                const activeSuggestion = suggestionsContainer.querySelector('.suggestion-active');
                if (activeSuggestion) {
                    e.preventDefault();
                    activeSuggestion.click();
                }
            }
        });

        // Cacher les suggestions au clic extérieur
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                this.hideSuggestions(suggestionsContainer);
            }
        });
    }

    async fetchSuggestions(query, suggestionsContainer, context) {
        try {
            const response = await fetch(`/api/recherche/suggestions?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            this.displaySuggestions(data.suggestions, suggestionsContainer, context);
        } catch (error) {
            console.error('Erreur lors de la récupération des suggestions:', error);
            this.hideSuggestions(suggestionsContainer);
        }
    }

    displaySuggestions(suggestions, suggestionsContainer, context) {
        if (suggestions.length === 0) {
            this.hideSuggestions(suggestionsContainer);
            return;
        }

        const maxSuggestions = context === 'navbar' ? 5 : 8;
        const limitedSuggestions = suggestions.slice(0, maxSuggestions);

        const html = limitedSuggestions.map((suggestion, index) => {
            const isCompact = context === 'navbar';
            
            return `
                <a href="${suggestion.url}" 
                   class="suggestion-item block px-4 py-${isCompact ? '2' : '3'} hover:bg-gray-50 border-b border-gray-100 last:border-b-0 cursor-pointer"
                   data-index="${index}">
                    <div class="flex items-center space-x-3">
                        <div class="w-${isCompact ? '6' : '8'} h-${isCompact ? '6' : '8'} ${
                            suggestion.type === 'annonce' 
                                ? 'bg-indigo-100 text-indigo-600' 
                                : 'bg-green-100 text-green-600'
                        } rounded-full flex items-center justify-center">
                            <i class="fas ${suggestion.type === 'annonce' ? 'fa-tag' : 'fa-user'} text-xs"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900 ${isCompact ? 'truncate' : ''} text-${isCompact ? 'sm' : 'base'}">
                                ${this.highlightMatch(suggestion.titre, suggestion.query || '')}
                            </div>
                            <div class="text-${isCompact ? 'xs' : 'sm'} text-gray-500 ${isCompact ? 'truncate' : ''}">
                                ${suggestion.description}
                            </div>
                        </div>
                        ${suggestion.prix ? `
                            <div class="text-${isCompact ? 'xs' : 'sm'} font-semibold text-indigo-600">
                                ${suggestion.prix}€
                            </div>
                        ` : ''}
                    </div>
                </a>
            `;
        }).join('');

        suggestionsContainer.innerHTML = html;
        suggestionsContainer.classList.remove('hidden');
    }

    navigateSuggestions(suggestionsContainer, isDown) {
        const suggestions = suggestionsContainer.querySelectorAll('.suggestion-item');
        const currentActive = suggestionsContainer.querySelector('.suggestion-active');
        
        let newIndex = -1;
        
        if (currentActive) {
            currentActive.classList.remove('suggestion-active');
            const currentIndex = parseInt(currentActive.dataset.index);
            newIndex = isDown ? currentIndex + 1 : currentIndex - 1;
        } else {
            newIndex = isDown ? 0 : suggestions.length - 1;
        }
        
        // Gérer le wrapping
        if (newIndex >= suggestions.length) newIndex = 0;
        if (newIndex < 0) newIndex = suggestions.length - 1;
        
        if (suggestions[newIndex]) {
            suggestions[newIndex].classList.add('suggestion-active');
            suggestions[newIndex].scrollIntoView({ block: 'nearest' });
        }
    }

    highlightMatch(text, query) {
        if (!query || query.length < 2) return text;
        
        const regex = new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
        return text.replace(regex, '<strong class="bg-yellow-200">$1</strong>');
    }

    hideSuggestions(suggestionsContainer) {
        suggestionsContainer.classList.add('hidden');
        suggestionsContainer.innerHTML = '';
    }
}

// Initialiser le système de recherche au chargement de la page
document.addEventListener('DOMContentLoaded', () => {
    new SearchSystem();
});

// Ajouter des styles CSS pour la suggestion active
const style = document.createElement('style');
style.textContent = `
    .suggestion-active {
        background-color: #f3f4f6 !important;
    }
    
    .suggestion-item:hover {
        background-color: #f9fafb;
    }
    
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
`;
document.head.appendChild(style);
