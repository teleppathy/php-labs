<?php

declare(strict_types=1);

/**
 * Робота з таблицею articles через PDO (усі запити — підготовлені).
 */
class ArticleRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * ПОВІЛЬНО (N+1): 1 запит на список + окремий запит «скільки статей у цього автора»
     * для кожної статті в циклі.
     */
    public function findAllWithAuthorCountSlow(): array
    {
        $articles = $this->pdo
            ->query('SELECT * FROM articles ORDER BY published_at DESC, id DESC')
            ->fetchAll();

        foreach ($articles as &$article) {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM articles WHERE author = :author');
            $stmt->execute([':author' => $article['author']]);
            $article['author_articles_count'] = (int) $stmt->fetchColumn();
        }
        unset($article);

        return $articles;
    }

    /**
     * ШВИДКО: 2 запити — список і один GROUP BY author для всіх авторів одразу.
     */
    public function findAllWithAuthorCountFast(): array
    {
        $articles = $this->pdo
            ->query('SELECT * FROM articles ORDER BY published_at DESC, id DESC')
            ->fetchAll();

        $counts = $this->pdo
            ->query('SELECT author, COUNT(*) AS cnt FROM articles GROUP BY author')
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach ($articles as &$article) {
            $article['author_articles_count'] = (int) ($counts[$article['author']] ?? 0);
        }
        unset($article);

        return $articles;
    }

    /** Фільтр за автором (використовує індекс idx_articles_author). */
    public function findByAuthor(string $author): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM articles WHERE author = :author ORDER BY published_at DESC, id DESC'
        );
        $stmt->execute([':author' => $author]);

        return $stmt->fetchAll();
    }

    /** Останні статті (саме цей запит кешується в api.php). */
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

    /** INSERT — повертає id нового запису. */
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

    /** Доменна дія «опублікувати»: published_at = NOW(). */
    public function publish(int $id): int
    {
        $stmt = $this->pdo->prepare('UPDATE articles SET published_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount();
    }
}
