<?php

namespace App\Services\WhatsApp\AutoReply;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Collection;

/**
 * Private chats only: the welcome message (first contact, or back after a long gap),
 * the numbered text menu ("1" → that topic as the question), and "0"/"القائمة" to show it again.
 *
 * Interactive WhatsApp buttons/lists are not used: they are unreliable on numbers connected
 * through Evolution (WhatsApp Web), so the menu is plain numbered text.
 */
class ConversationOpener
{
    private const GREETINGS = [
        'مرحبا', 'مرحباً', 'مرحبا بك', 'اهلا', 'أهلا', 'أهلاً', 'اهلين', 'هلا', 'هلو', 'السلام عليكم', 'سلام عليكم', 'السلام عليكم ورحمة الله',
        'السلام عليكم ورحمة الله وبركاته', 'صباح الخير', 'مساء الخير', 'هاي', 'hi', 'hello', 'hey', 'salam',
    ];

    private const MENU_WORDS = ['0', '٠', 'القائمة', 'قائمة', 'menu'];

    /** True when the chat is new, or the contact has been silent for at least $afterDays. */
    public function isNewConversation(WhatsAppChat $chat, Collection $current, int $afterDays): bool
    {
        $previous = WhatsAppMessage::query()
            ->where('chat_id', $chat->id)
            ->where('id', '<', $current->first()->id)
            ->where('direction', WhatsAppMessage::DIRECTION_INBOUND)
            ->latest('id')
            ->value('created_at');

        return $previous === null || now()->diffInDays($previous, true) >= $afterDays;
    }

    public function welcomeText(array $settings): string
    {
        $text = trim((string) ($settings['auto_reply_welcome_message'] ?? ''));
        $menu = $this->menuText($settings);

        return trim($text.($menu !== '' ? "\n\n".$menu : ''));
    }

    /** "اختر رقماً…\n1. …" or '' when the menu is off/empty. */
    public function menuText(array $settings): string
    {
        $items = $this->menuItems($settings);
        if ($items === []) {
            return '';
        }

        $lines = ['اختر رقماً أو اكتب سؤالك مباشرة:'];
        foreach ($items as $i => $item) {
            $lines[] = ($i + 1).'. '.$item;
        }

        return implode("\n", $lines);
    }

    /** The menu item chosen by a bare number ("2", "٢"), or null. */
    public function menuChoice(string $text, array $settings): ?string
    {
        $items = $this->menuItems($settings);
        $digits = $this->westernDigits(trim($text));
        if ($items === [] || ! preg_match('/^\d{1,2}$/', $digits)) {
            return null;
        }

        return $items[(int) $digits - 1] ?? null;
    }

    public function asksForMenu(string $text, array $settings): bool
    {
        return $this->menuItems($settings) !== [] && in_array(mb_strtolower(trim($text)), self::MENU_WORDS, true);
    }

    /** A message that is only a greeting (nothing to answer once the welcome is sent). */
    public function isOnlyGreeting(string $text): bool
    {
        $clean = trim(preg_replace('/[\p{P}\p{S}\s]+/u', ' ', mb_strtolower($text)) ?? '');

        return $clean !== '' && in_array($clean, array_map(fn ($g) => mb_strtolower($g), self::GREETINGS), true);
    }

    /** @return string[] */
    private function menuItems(array $settings): array
    {
        return ($settings['auto_reply_menu_enabled'] ?? false) ? array_values((array) ($settings['auto_reply_menu_items'] ?? [])) : [];
    }

    private function westernDigits(string $text): string
    {
        return strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }
}
