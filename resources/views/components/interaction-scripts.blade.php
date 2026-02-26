<script>
    document.addEventListener('DOMContentLoaded', function() {
        const csrfToken = document.querySelector('input[name="_token"]')?.value;

        // Helper function for fetch requests
        async function postData(url, data) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(data)
            });
            return response.json();
        }

        // Handle Like & Support
        document.querySelectorAll('.ajax-interaction-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const data = Object.fromEntries(formData.entries());
                const button = this.querySelector('button');
                const originalContent = button.innerHTML;
                
                // Optional: Add loading state
                button.disabled = true;
                button.style.opacity = '0.7';

                try {
                    const result = await postData(this.action, data);
                    
                    if (result.status === 'success') {
                        const responseData = result.data;
                        
                        // Update UI based on type
                        if (responseData.hasOwnProperty('liked')) {
                            // Update Like UI
                            const icon = button.querySelector('i');
                            
                            if (responseData.liked) {
                                icon.classList.remove('far');
                                icon.classList.add('fas');
                                button.classList.add('text-pink-500');
                                button.classList.remove('text-slate-400', 'text-slate-500');
                                
                                // For detail page (has background)
                                if (button.classList.contains('bg-slate-50')) {
                                    button.classList.remove('bg-slate-50');
                                    button.classList.add('bg-pink-50');
                                }
                            } else {
                                icon.classList.remove('fas');
                                icon.classList.add('far');
                                button.classList.remove('text-pink-500');
                                
                                // Restore correct class
                                if (button.classList.contains('bg-pink-50') || button.classList.contains('bg-slate-50')) {
                                    button.classList.add('text-slate-500');
                                    button.classList.remove('bg-pink-50');
                                    button.classList.add('bg-slate-50');
                                } else {
                                    button.classList.add('text-slate-400');
                                }
                            }
                            
                            // Update count text
                            const currentText = button.textContent.trim();
                            const hasLikesText = currentText.toLowerCase().includes('likes');
                            let newText = responseData.likes_count;
                            if (hasLikesText) newText += ' Likes';
                            
                            button.innerHTML = `<i class="${icon.className}"></i> ${newText}`;
                        } 
                        else if (responseData.hasOwnProperty('supported')) {
                            // Update Support UI
                            const icon = button.querySelector('i');
                            
                            if (responseData.supported) {
                                icon.classList.remove('far');
                                icon.classList.add('fas');
                                
                                // Detail Curhat (bg-pink-50 -> bg-pink-100, text-pink-500 -> text-pink-600)
                                if (button.classList.contains('bg-pink-50')) {
                                    button.classList.remove('bg-pink-50', 'text-pink-500');
                                    button.classList.add('bg-pink-100', 'text-pink-600');
                                } 
                                // Detail Community (bg-slate-50 -> bg-amber-50, text-slate-500 -> text-amber-500)
                                else if (button.classList.contains('bg-slate-50')) {
                                    button.classList.remove('bg-slate-50', 'text-slate-500');
                                    button.classList.add('bg-amber-50', 'text-amber-500');
                                }
                                // Feed (text-slate-400 -> text-amber-500)
                                else {
                                    button.classList.remove('text-slate-400');
                                    button.classList.add('text-amber-500');
                                }
                            } else {
                                icon.classList.remove('fas');
                                icon.classList.add('far');
                                
                                // Detail Curhat
                                if (button.classList.contains('bg-pink-100')) {
                                    button.classList.remove('bg-pink-100', 'text-pink-600');
                                    button.classList.add('bg-pink-50', 'text-pink-500');
                                }
                                // Detail Community
                                else if (button.classList.contains('bg-amber-50')) {
                                    button.classList.remove('bg-amber-50', 'text-amber-500');
                                    button.classList.add('bg-slate-50', 'text-slate-500');
                                }
                                // Feed
                                else {
                                    button.classList.remove('text-amber-500');
                                    button.classList.add('text-slate-400');
                                }
                            }
                            
                            // Update count text
                            const currentText = button.textContent.trim();
                            const hasSupportText = currentText.toLowerCase().includes('support');
                            let newText = responseData.supports_count;
                            if (hasSupportText) newText += ' Support';
                            
                            button.innerHTML = `<i class="${icon.className}"></i> ${newText}`;
                        }
                    }
                } catch (error) {
                    console.error('Interaction error:', error);
                    alert('Gagal memproses interaksi. Silakan coba lagi.');
                } finally {
                    button.disabled = false;
                    button.style.opacity = '1';
                }
            });
        });

        // Handle Comments
        document.querySelectorAll('.ajax-comment-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const data = Object.fromEntries(formData.entries());
                const button = this.querySelector('button[type="submit"]');
                const textarea = this.querySelector('textarea[name="content"]');
                const originalText = button.textContent;
                
                button.disabled = true;
                button.textContent = 'Sending...';

                try {
                    const result = await postData(this.action, data);
                    const responseData = result; // Assuming API returns { status: 'success', data: { comment: {...}, comments_count: N } }
                    
                    if (responseData.status === 'success') {
                        // Clear textarea
                        if(textarea) textarea.value = '';
                        
                        // Check if it's a reply (has parent_id)
                        const parentId = data.parent_id;
                        
                        if (parentId) {
                            // Find the parent comment container to append reply
                            const replyForm = document.getElementById(`reply-form-${parentId}`);
                            if (replyForm) {
                                replyForm.classList.add('hidden'); // Hide form
                                
                                // Find or create replies container
                                let repliesContainer = replyForm.nextElementSibling;
                                if (!repliesContainer || !repliesContainer.classList.contains('border-l-2')) {
                                    // Create container if not exists
                                    const newContainer = document.createElement('div');
                                    newContainer.className = 'mt-4 space-y-4 pl-4 border-l-2 border-slate-100';
                                    replyForm.parentNode.insertBefore(newContainer, replyForm.nextSibling);
                                    repliesContainer = newContainer;
                                }

                                const comment = responseData.data.comment;
                                const userPhoto = comment.user_photo || `https://ui-avatars.com/api/?name=${encodeURIComponent(comment.user_name || 'User')}&background=random`;
                                const youBadge = comment.is_own ? '<span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold border border-slate-200">You</span>' : '';

                                const newReplyHtml = `
                                    <div class="flex gap-3 animate-fade-in-up">
                                        <div class="w-8 h-8 rounded-lg bg-slate-100 flex-shrink-0 overflow-hidden">
                                            <img src="${userPhoto}" class="w-full h-full object-cover">
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex justify-between items-start mb-1">
                                                <div class="flex items-center gap-2">
                                                    <h5 class="font-bold text-slate-700 text-xs">${comment.user_name || 'You'}</h5>
                                                    ${youBadge}
                                                </div>
                                                <span class="text-[10px] font-bold text-slate-400">Just now</span>
                                            </div>
                                            <p class="text-slate-600 text-xs leading-relaxed mb-2">${comment.content}</p>
                                            
                                            <!-- Like Reply (Visual only initially) -->
                                            <button class="text-[10px] font-bold text-slate-400 hover:text-pink-500 flex items-center gap-1 transition-colors">
                                                <i class="far fa-heart"></i> 0
                                            </button>
                                        </div>
                                    </div>
                                `;
                                
                                repliesContainer.insertAdjacentHTML('beforeend', newReplyHtml);
                            }
                        } else {
                            // Main comment
                            const commentsList = document.getElementById('comments-list');
                            if (commentsList) {
                                // Check if empty state exists and remove it
                                const emptyState = commentsList.querySelector('.text-center.opacity-50');
                                if (emptyState) emptyState.remove();
                                
                                const comment = responseData.data.comment;
                                const userPhoto = comment.user_photo || `https://ui-avatars.com/api/?name=${encodeURIComponent(comment.user_name || 'User')}&background=random`;
                                const youBadge = comment.is_own ? '<span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold border border-slate-200">You</span>' : '';

                                const newCommentHtml = `
                                    <div class="glass-card p-6 animate-fade-in-up">
                                        <div class="flex gap-4">
                                            <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                                                <img src="${userPhoto}" class="w-full h-full object-cover">
                                            </div>
                                            <div class="flex-1">
                                                <div class="flex justify-between items-start mb-2">
                                                    <div class="flex items-center gap-2">
                                                        <h5 class="font-bold text-slate-700 text-sm">${comment.user_name || 'You'}</h5>
                                                        ${youBadge}
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-[10px] font-bold text-slate-400">Just now</span>
                                                    </div>
                                                </div>
                                                <p class="text-slate-600 text-sm leading-relaxed">${comment.content}</p>
                                                
                                                <!-- Action Buttons -->
                                                <div class="flex items-center gap-4 mt-3">
                                                    <button class="text-xs font-bold text-slate-400 hover:text-pink-500 flex items-center gap-1 transition-colors">
                                                        <i class="far fa-heart"></i> 0
                                                    </button>
                                                    <button class="text-xs font-bold text-slate-400 hover:text-blue-500 flex items-center gap-1 transition-colors">
                                                        <i class="far fa-comment-dots"></i> Reply
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                `;
                                
                                commentsList.insertAdjacentHTML('afterbegin', newCommentHtml);
                            }
                        }
                    }
                } catch (error) {
                    console.error('Comment error:', error);
                    alert('Gagal mengirim komentar. Silakan coba lagi.');
                } finally {
                    button.disabled = false;
                    button.textContent = originalText;
                }
            });
        });
    });
</script>
