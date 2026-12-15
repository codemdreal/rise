<?php

namespace App\Libraries;

use App\Libraries\AI_assistant;

/**
 * AI suggestions for a ticket: type, labels, assignee, summary, reply draft and related KB articles.
 * Used by the ticket view (AI triage modal) and the ticket automations (AI actions).
 * The agent is the setting ai_ticket_triage_agent.
 */
class Ticket_ai_triage {

    const MAX_CONVERSATION_LENGTH = 8000;
    const MAX_KB_ARTICLES = 100;
    const MAX_TEAM_MEMBERS = 100;

    // the bot user id of the ticket comments (shown as the app title)
    const BOT_USER_ID = 999999999;

    private $AI_assistant;
    private $Tickets_model;
    private $Ticket_comments_model;

    public function __construct() {
        $this->AI_assistant = new AI_assistant();
        $this->Tickets_model = model("App\Models\Tickets_model");
        $this->Ticket_comments_model = model("App\Models\Ticket_comments_model");
    }

    static function get_agent_id() {
        return get_setting("ai_ticket_triage_agent");
    }

    static function is_enabled() {
        $agent_id = self::get_agent_id();
        return $agent_id && model("App\Models\AI_agents_model")->get_usable_agent($agent_id);
    }

    /**
     * @param int $ticket_id
     * @param array $assign_to_candidates team member ids the ticket can be assigned to (empty = all active team members)
     * @return array ['ticket_type_id', 'label_ids' => [], 'assigned_to', 'summary', 'suggested_reply', 'kb_articles' => [[id, title, url]]] or ['error' => reason]
     */
    function get_suggestions($ticket_id, $assign_to_candidates = array()) {
        $ticket_info = $this->Tickets_model->get_details(array("id" => $ticket_id))->getRow();
        if (!$ticket_info) {
            return array("error" => "Ticket not found.");
        }

        $options = $this->_get_options($assign_to_candidates);

        $instructions = 'You are a support desk assistant. Read the ticket and suggest how to handle it.
            Pick ids only from the given lists. Use null or an empty list when nothing fits well.

            Return this JSON:
            {
            "ticket_type_id": <id from TICKET TYPES or null>,
            "label_ids": [<ids from LABELS, at most 3>],
            "assigned_to": <id from TEAM MEMBERS who fits the topic best, or null>,
            "summary": "<the issue and what the customer wants, 1-3 sentences>",
            "suggested_reply": "<a helpful, polite reply to the customer in the language of the customer\'s messages. Use the KNOWLEDGE BASE titles only as hints, never invent facts, prices or promises>",
            "kb_article_ids": [<ids from KNOWLEDGE BASE related to the issue, at most 3>]
            }';

        $content = "TICKET TYPES:\n" . $this->AI_assistant->get_id_list_text($options["ticket_types"])
            . "\n\nLABELS:\n" . $this->AI_assistant->get_id_list_text($options["labels"])
            . "\n\nTEAM MEMBERS:\n" . $this->AI_assistant->get_id_list_text($options["team_members"])
            . "\n\nKNOWLEDGE BASE:\n" . $this->AI_assistant->get_id_list_text($options["kb_articles"])
            . "\n\nTICKET:\nTitle: " . $ticket_info->title
            . "\nCurrent type: " . $ticket_info->ticket_type
            . ($ticket_info->company_name ? "\nClient: " . $ticket_info->company_name : "")
            . "\n\nCONVERSATION (oldest first):\n" . $this->_get_conversation_text($ticket_id);

        $response = $this->AI_assistant->get_json_response(self::get_agent_id(), $instructions, $content);
        if (get_array_value($response, "error")) {
            return $response;
        }

        // keep only the valid ids
        $ticket_type_id = get_array_value($response, "ticket_type_id");
        $assigned_to = get_array_value($response, "assigned_to");

        $kb_articles = array();
        foreach ($this->_get_valid_ids(get_array_value($response, "kb_article_ids"), $options["kb_articles"], 3) as $article_id) {
            $kb_articles[] = array("id" => $article_id, "title" => $options["kb_articles"][$article_id], "url" => get_help_article_url("knowledge_base", $article_id, $options["kb_articles"][$article_id]));
        }

        return array(
            "ticket_type_id" => isset($options["ticket_types"][$ticket_type_id]) ? (int) $ticket_type_id : 0,
            "label_ids" => $this->_get_valid_ids(get_array_value($response, "label_ids"), $options["labels"], 3),
            "assigned_to" => isset($options["team_members"][$assigned_to]) ? (int) $assigned_to : 0,
            "summary" => trim((string) get_array_value($response, "summary")),
            "suggested_reply" => trim((string) get_array_value($response, "suggested_reply")),
            "kb_articles" => $kb_articles,
            "options" => $options
        );
    }

    /**
     * Save the suggestions to the ticket.
     *
     * @param array $fields any of ticket_type_id, labels, assigned_to, note
     * @return array the saved fields
     */
    function apply($ticket_id, $suggestions, $fields = array()) {
        $ticket_info = $this->Tickets_model->get_one($ticket_id);
        if (!$ticket_info->id) {
            return array();
        }

        $data = array();
        $saved_fields = array();

        $ticket_type_id = get_array_value($suggestions, "ticket_type_id");
        if (in_array("ticket_type_id", $fields) && $ticket_type_id && $ticket_type_id != $ticket_info->ticket_type_id) {
            $data["ticket_type_id"] = $ticket_type_id;
        }

        $label_ids = get_array_value($suggestions, "label_ids");
        if (in_array("labels", $fields) && $label_ids) {
            $labels = array_unique(array_filter(array_merge(explode(",", (string) $ticket_info->labels), $label_ids)));
            $data["labels"] = implode(",", $labels);
        }

        $assigned_to = get_array_value($suggestions, "assigned_to");
        if (in_array("assigned_to", $fields) && $assigned_to && $assigned_to != $ticket_info->assigned_to) {
            $data["assigned_to"] = $assigned_to;
        }

        if ($data && $this->Tickets_model->ci_save($data, $ticket_id)) {
            $saved_fields = array_keys($data);

            if (isset($data["assigned_to"])) {
                log_notification("ticket_assigned", array("ticket_id" => $ticket_id, "to_user_id" => $assigned_to));
            }
        }

        if (in_array("note", $fields) && $this->_save_note($ticket_id, $suggestions)) {
            $saved_fields[] = "note";
        }

        return $saved_fields;
    }

    // internal note with the summary, reply draft and kb articles
    private function _save_note($ticket_id, $suggestions) {
        $lines = array();

        $summary = get_array_value($suggestions, "summary");
        if ($summary) {
            $lines[] = app_lang("ai_summary") . ":\n" . $summary;
        }

        $suggested_reply = get_array_value($suggestions, "suggested_reply");
        if ($suggested_reply) {
            $lines[] = app_lang("ai_suggested_reply") . ":\n" . $suggested_reply;
        }

        $kb_articles = get_array_value($suggestions, "kb_articles");
        if ($kb_articles) {
            $article_lines = array();
            foreach ($kb_articles as $article) {
                $article_lines[] = $article["title"] . " - " . $article["url"];
            }
            $lines[] = app_lang("related_articles") . ":\n" . implode("\n", $article_lines);
        }

        if (!$lines) {
            return false;
        }

        $data = array(
            "description" => implode("\n\n", $lines),
            "ticket_id" => $ticket_id,
            "created_by" => self::BOT_USER_ID,
            "created_at" => get_current_utc_time(),
            "is_note" => 1
        );

        $data = clean_data($data);
        return $this->Ticket_comments_model->ci_save($data);
    }

    private function _get_options($assign_to_candidates = array()) {
        $Ticket_types_model = model("App\Models\Ticket_types_model");
        $Labels_model = model("App\Models\Labels_model");
        $Users_model = model("App\Models\Users_model");
        $Help_articles_model = model("App\Models\Help_articles_model");

        $labels = array();
        foreach ($Labels_model->get_details(array("context" => "ticket"))->getResult() as $label) {
            $labels[$label->id] = $label->title;
        }

        $team_members = array();
        $users_where = array("deleted" => 0, "status" => "active", "user_type" => "staff");
        foreach ($Users_model->get_all_where($users_where, self::MAX_TEAM_MEMBERS)->getResult() as $user) {
            if ($assign_to_candidates && !in_array($user->id, $assign_to_candidates)) {
                continue;
            }
            $team_members[$user->id] = trim($user->first_name . " " . $user->last_name) . ($user->job_title ? " (" . $user->job_title . ")" : "");
        }

        $kb_articles = array();
        $articles = $Help_articles_model->get_details(array("type" => "knowledge_base", "status" => "active", "only_active_categories" => true))->getResult();
        foreach (array_slice($articles, 0, self::MAX_KB_ARTICLES) as $article) {
            $kb_articles[$article->id] = $article->title;
        }

        return array(
            "ticket_types" => $Ticket_types_model->get_dropdown_list(array("title"), "id"),
            "labels" => $labels,
            "team_members" => $team_members,
            "kb_articles" => $kb_articles
        );
    }

    private function _get_conversation_text($ticket_id) {
        $comments = $this->Ticket_comments_model->get_details(array("ticket_id" => $ticket_id))->getResult();

        $messages = array();
        foreach ($comments as $comment) {
            if ($comment->created_by == self::BOT_USER_ID) {
                continue; // auto replies and earlier ai notes
            }

            $author = $comment->user_type === "staff" ? "Support (" . $comment->created_by_user . ")" : "Customer";
            $messages[] = ($comment->is_note ? "[internal note] " : "") . $author . ":\n" . $this->AI_assistant->get_plain_text($comment->description);
        }

        // keep the first message (the issue) and the latest ones
        $text = implode("\n\n", $messages);
        if (mb_strlen($text) > self::MAX_CONVERSATION_LENGTH && count($messages) > 1) {
            $first = mb_substr($messages[0], 0, (int) (self::MAX_CONVERSATION_LENGTH / 2));
            $text = $first . "\n\n[...]\n\n" . mb_substr($text, -(int) (self::MAX_CONVERSATION_LENGTH / 2));
        }

        return mb_substr($text, 0, self::MAX_CONVERSATION_LENGTH);
    }

    private function _get_valid_ids($ids, $list, $max) {
        $valid_ids = array();
        foreach (is_array($ids) ? $ids : array() as $id) {
            if (is_numeric($id) && isset($list[$id]) && !in_array((int) $id, $valid_ids)) {
                $valid_ids[] = (int) $id;
            }
        }

        return array_slice($valid_ids, 0, $max);
    }
}
