/**
 * Главный JS файл
 */

$(document).ready(function() {
    // Автообновление событий трансляции
    const eventsContainer = $('#events-container');
    if (eventsContainer.length && eventsContainer.data('broadcast-id')) {
        const broadcastId = eventsContainer.data('broadcast-id');
        
        setInterval(function() {
            $.ajax({
                url: 'ajax/get_events.php',
                data: { broadcast_id: broadcastId },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.events.length > 0) {
                        eventsContainer.html(renderEvents(response.events));
                        eventsContainer.scrollTop(eventsContainer[0].scrollHeight);
                    }
                }
            });
        }, 15000);
    }
    
    // Автообновление комментариев
    const commentsContainer = $('#comments-container');
    if (commentsContainer.length && commentsContainer.data('broadcast-id')) {
        const broadcastId = commentsContainer.data('broadcast-id');
        
        setInterval(function() {
            $.ajax({
                url: 'ajax/get_comments.php',
                data: { broadcast_id: broadcastId },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.comments.length > 0) {
                        commentsContainer.html(renderComments(response.comments));
                    }
                }
            });
        }, 20000);
    }
    
    // Отправка комментария
    $('#comment-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Отправка...');
        
        $.ajax({
            url: 'ajax/add_comment.php',
            method: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    form.find('textarea').val('');
                    // Добавляем комментарий в начало
                    const newComment = `
                        <div class="comment-item">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="comment-author">${escapeHtml(response.comment.username)}</span>
                                <span class="comment-date">только что</span>
                            </div>
                            <p class="mb-0">${escapeHtml(response.comment.content)}</p>
                        </div>
                    `;
                    commentsContainer.prepend(newComment);
                } else {
                    showToast(response.message || 'Ошибка отправки', 'danger');
                }
            },
            error: function() {
                showToast('Ошибка соединения', 'danger');
            },
            complete: function() {
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Поиск
    let searchTimeout;
    $('#search-input').on('input', function() {
        const query = $(this).val().trim();
        const resultsContainer = $('#search-results');
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            resultsContainer.hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            $.ajax({
                url: 'ajax/search.php',
                data: { q: query },
                dataType: 'json',
                success: function(response) {
                    if (response.results && response.results.length > 0) {
                        let html = '';
                        response.results.forEach(function(item) {
                            const icon = item.type === 'team' ? 'shield' : (item.type === 'competition' ? 'trophy' : 'broadcast');
                            const url = item.type === 'team' ? 'team.php?id=' + item.id : 
                                       (item.type === 'competition' ? 'competition.php?id=' + item.id : 'broadcast.php?id=' + item.id);
                            html += `
                                <a href="${url}" class="dropdown-item d-flex align-items-center">
                                    <i class="bi bi-${icon} me-2 text-primary"></i>
                                    <div>
                                        <div class="fw-medium">${escapeHtml(item.name)}</div>
                                        <small class="text-muted">${escapeHtml(item.subtitle || '')}</small>
                                    </div>
                                </a>
                            `;
                        });
                        resultsContainer.html(html).show();
                    } else {
                        resultsContainer.html('<div class="dropdown-item text-muted">Ничего не найдено</div>').show();
                    }
                }
            });
        }, 300);
    });
    
    // Скрытие результатов поиска при клике вне
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.search-box').length) {
            $('#search-results').hide();
        }
    });
});

// Рендер событий
function renderEvents(events) {
    if (!events || events.length === 0) {
        return '<div class="text-center text-muted py-4"><p>Событий пока нет</p></div>';
    }
    
    let html = '';
    events.forEach(function(event) {
        const minute = event.minute !== null ? `<span class="event-minute">${event.minute}'</span>` : '';
        html += `<div class="event-item ${event.event_type}">${minute}${escapeHtml(event.message)}</div>`;
    });
    
    return html;
}

// Рендер комментариев
function renderComments(comments) {
    if (!comments || comments.length === 0) {
        return '<div class="text-center text-muted py-4"><p class="small mb-0">Пока нет комментариев</p></div>';
    }
    
    let html = '';
    comments.forEach(function(comment) {
        const likes = comment.likes_count > 0 ? 
            `<div class="comment-likes"><i class="bi bi-heart-fill"></i> ${comment.likes_count}</div>` : '';
        html += `
            <div class="comment-item">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="comment-author">${escapeHtml(comment.username)}</span>
                    <span class="comment-date">${formatDate(comment.created_at)}</span>
                </div>
                <p class="mb-1">${escapeHtml(comment.content).replace(/\n/g, '<br>')}</p>
                ${likes}
            </div>
        `;
    });
    
    return html;
}

// Экранирование HTML
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Форматирование даты
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);
    
    if (diff < 60) return 'только что';
    if (diff < 3600) return Math.floor(diff / 60) + ' мин. назад';
    if (diff < 86400) return Math.floor(diff / 3600) + ' ч. назад';
    
    return date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
}

// Показать уведомление
function showToast(message, type = 'info') {
    const toast = $(`
        <div class="alert alert-${type} alert-dismissible fade show position-fixed" 
             style="top: 80px; right: 20px; z-index: 9999;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    
    $('body').append(toast);
    
    setTimeout(function() {
        toast.fadeOut(300, function() { $(this).remove(); });
    }, 3000);
}
