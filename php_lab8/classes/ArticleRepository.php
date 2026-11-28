<?php

declare(strict_types=1);

/**
 * Робота з таблицею articles. Усі значення передаються лише через підготовлені запити;
 * у текст SQL потрапляють тільки фіксовані фрагменти коду, ніколи — дані користувача.
 */
class ArticleRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Пошук/фільтр: за автором (точно) і/або за фрагментом заголовка (LIKE). Найновіші першими. */
    public function search(?string $author = null, ?string $query = null): array
    {
        $where = [];
        $params = [];

        if ($author !== null && $author !== '') {
            $where[] = 'author = :author';
            $params[':author'] = $author;
        }

        if ($query !== null && $query !== '') {
            $where[] = 'title LIKE :pattern';
            // службові символи LIKE (% _ \) екрануються — шукаємо їх як звичайний текст
            $params[':pattern'] = '%' . addcslashes($query, '%_\\') . '%';
        }

        $sql = 'SELECT * FROM articles';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY published_at DESC, id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** Кількість статей кожного автора одним запитом (GROUP BY замість N+1). */
    public function authorCounts(): array
    {
        return $this->pdo
            ->query('SELECT author, COUNT(*) AS cnt FROM articles GROUP BY author')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function authors(): array
    {
        return $this->pdo
            ->query('SELECT DISTINCT author FROM articles ORDER BY author')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listRecent(int $limit): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM articles ORDER BY published_at DESC, id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM articles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(string $title, string $content, string $author, string $publishedAt): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO articles (title, content, author, published_at)
             VALUES (:title, :content, :author, :published_at)'
        );
        $stmt->execute([
            ':title'        => $title,
            ':content'      => $content,
            ':author'       => $author,
            ':published_at' => $publishedAt,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $title, string $content, string $author, string $publishedAt): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE articles
             SET title = :title, content = :content, author = :author, published_at = :published_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':title'        => $title,
            ':content'      => $content,
            ':author'       => $author,
            ':published_at' => $publishedAt,
            ':id'           => $id,
        ]);

        return $stmt->rowCount();
    }

    public function delete(int $id): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM articles WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount();
    }

    /** Доменна дія «опублікувати»: published_at = NOW(). */
    public function publish(int $id): int
    {
        $stmt = $this->pdo->prepare('UPDATE articles SET published_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount();
    }
}
