<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class FormattedText extends Component
{
    public $content;
    public $todos;
    public $noteId;

    /**
     * Create a new component instance.
     */
    public function __construct($content, $todos = [], $noteId = null)
    {
        $this->content = $content;
        $this->todos = $todos;
        $this->noteId = $noteId;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        // 1. Escape HTML first for safety
        $text = e($this->content); 
        
        // Analyze Content Type: Mixed (Text + List) or Pure List
        // If content has lines that are NOT headers/metadata/list-items, it's mixed.
        // Simplified check: Remove list items, if remaining text (trimmed) is substantial > 0, it's mixed.
        $textWithoutList = preg_replace('/^-\s+(.+?)(\r?\n|$)/m', '', $text);
        $textWithoutList = preg_replace('/^##\s+(.+?)(\r?\n|$)/m', '', $textWithoutList); // Ignore headers
        $isMixed = strlen(trim($textWithoutList)) > 0;

        // 2. Heading: ## [Text] -> <h2>
        $text = preg_replace('/^##\s+(.+?)(\r?\n|$)/m', '<h2 class="text-2xl font-black text-slate-800 mt-6 mb-3 border-b border-slate-100 pb-2">$1</h2>', $text);

        // 3. Bold: *[Text]* -> <strong>
        $text = preg_replace('/\*(.+?)\*/', '<strong class="font-black text-slate-900">$1</strong>', $text);

        // 4. Underscore/Underline: +[Text]+ -> <u> (Styled)
        $text = preg_replace('/\+(.+?)\+/', '<span class="underline decoration-wavy decoration-pink-400 underline-offset-4 font-bold text-slate-700">$1</span>', $text);

        // 5. Italic: _[Text]_ -> <em>
        $text = preg_replace('/_(.+?)_/', '<em class="italic text-slate-600 font-serif">$1</em>', $text);

        // 6. Tags: #[Text] -> Tag Style
        $text = preg_replace('/(?<!#)#([a-zA-Z0-9_]+)/', '<span class="inline-block px-2 py-0.5 rounded-md bg-blue-50 text-blue-600 font-bold text-xs uppercase tracking-wider cursor-pointer hover:bg-blue-100 transition-colors">#$1</span>', $text);

        // 7. Lists: - [Text] -> Always Checkbox (if in detail view)
        // If noteId is provided, we assume we are in Detail View, so we render interactive checkboxes.
        // If noteId is NOT provided (e.g. index/preview), we render bullets.
        $todoIndex = 0;
        $todos = $this->todos;
        $noteId = $this->noteId;
        
        $text = preg_replace_callback('/^-\s+(.+?)(\r?\n|$)/m', function($matches) use ($todos, $noteId, &$todoIndex) {
            $itemText = $matches[1];
            $suffix = $matches[2]; // newline
            
            if ($noteId) {
                // Detail View: Always Render as Interactive Checkbox (even in mixed content)
                $done = false;
                if (isset($todos[$todoIndex])) {
                    $done = $todos[$todoIndex]['done'] ?? false;
                }
                $currentIndex = $todoIndex;
                $todoIndex++;
                
                $checkedClass = $done ? 'bg-blue-500 border-blue-500' : 'bg-white';
                $checkIcon = $done ? '<i class="fas fa-check text-xs"></i>' : '';
                $textClass = $done ? 'line-through text-slate-400' : '';
                
                return '<div class="flex items-start gap-3 my-2 group cursor-pointer todo-item" onclick="toggleTodo(\'' . $noteId . '\', ' . $currentIndex . ', this)">
                    <div class="mt-1 w-5 h-5 rounded border-2 border-slate-300 flex items-center justify-center text-white transition-colors ' . $checkedClass . ' checkbox-box">
                        ' . $checkIcon . '
                    </div>
                    <span class="text-slate-700 font-medium leading-relaxed flex-1 transition-colors todo-text ' . $textClass . '">' . $itemText . '</span>
                </div>' . $suffix;
            } else {
                // Preview View: Render as Bullet Point
                return '<div class="flex items-start gap-3 my-1 ml-4">
                    <span class="text-slate-400 mt-1.5 text-[8px]"><i class="fas fa-circle"></i></span>
                    <span class="text-slate-700 font-medium leading-relaxed flex-1">' . $itemText . '</span>
                </div>' . $suffix;
            }
        }, $text);

        // 8. Code: `[Text]` -> <code>
        $text = preg_replace('/`(.+?)`/', '<code class="bg-slate-100 text-pink-500 font-mono px-1.5 py-0.5 rounded text-sm border border-slate-200">$1</code>', $text);

        // 9. Convert newlines to <br>
        $text = nl2br($text);

        return view('components.formatted-text', ['formattedContent' => new HtmlString($text)]);
    }
}
