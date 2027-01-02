export type ChatAction = App.DTOs.Chat.ChatActionData
export type ChatCard = App.DTOs.Chat.ChatCardData
export type ChatCardField = App.DTOs.Chat.ChatCardFieldData
export type ChatState = App.DTOs.Chat.ChatStateData
export type ChatErrorCode = App.Enums.ChatErrorCode

/** What the server sends while Bob answers, see App\Ai\ChatEventPresenter and App\Services\ChatService. */
export type ChatEvent =
    | { type: 'text'; delta: string }
    | { type: 'tool'; tool: string }
    | { type: 'approval'; card: ChatCard }
    | { type: 'action'; action: ChatAction }
    | { type: 'error'; code: ChatErrorCode }
    | { type: 'done'; conversation_id: string | null; saved: boolean }

/** Problems noticed by the browser. */
export type ChatProblem = ChatErrorCode | 'connection' | 'expired' | 'signed_out' | 'too_fast' | 'too_long'

export interface ChatMessageView {
    key: string
    role: 'user' | 'assistant'
    text: string
    actions: ChatAction[]
}
