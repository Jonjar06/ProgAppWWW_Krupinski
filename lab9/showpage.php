<?php
/**
 * Zwraca opublikowaną podstronę o podanym aliasie.
 *
 * @param PDO $pdo Połączenie PDO.
 * @param string $alias Alias podstrony.
 * @return array|null Rekord lub null, gdy brak.
 */
function PokazPodstrone($pdo, $alias)
{
    try {
        $stmt = $pdo->prepare("SELECT id, page_title, page_content FROM page_list WHERE alias = :alias AND status = 1 LIMIT 1");
        $stmt->execute(['alias' => $alias]);
        $rekord = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rekord ? $rekord : null;
    } catch (PDOException $e) {
        error_log("Błąd zapytania w PokazPodstrone: " . $e->getMessage());
        throw new Exception("Błąd bazy danych.");
    }
}