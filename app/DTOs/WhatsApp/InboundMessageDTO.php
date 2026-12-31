<?php

namespace App\DTOs\WhatsApp;

class InboundMessageDTO
{
    /**
     * @param  string  $from  The person who wrote the message (individual JID / LID). Kept for compatibility.
     * @param  string  $chatJid  The conversation: the person's JID for private chats, the group JID (@g.us) for groups.
     * @param  string[]  $mentionedJids  JIDs mentioned with @ in the message.
     * @param  bool  $fromMe  Sent from our own number (API send or typed on the phone).
     */
    public function __construct(
        public string $messageId,
        public string $from,
        public int $timestamp,
        public string $type,
        public ?string $textBody = null,
        public array $metadata = [],
        public string $chatJid = '',
        public bool $isGroup = false,
        public ?string $senderName = null,
        public bool $fromMe = false,
        public ?string $quotedMessageId = null,
        public ?string $quotedParticipant = null,
        public array $mentionedJids = [],
        public ?string $reactionTargetId = null,
    ) {
        if ($this->chatJid === '') {
            $this->chatJid = $this->from;
        }
    }

    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'from' => $this->from,
            'chat_jid' => $this->chatJid,
            'is_group' => $this->isGroup,
            'sender_name' => $this->senderName,
            'from_me' => $this->fromMe,
            'quoted_message_id' => $this->quotedMessageId,
            'quoted_participant' => $this->quotedParticipant,
            'mentioned_jids' => $this->mentionedJids,
            'timestamp' => $this->timestamp,
            'type' => $this->type,
            'text_body' => $this->textBody,
            'metadata' => $this->metadata,
        ];
    }
}
