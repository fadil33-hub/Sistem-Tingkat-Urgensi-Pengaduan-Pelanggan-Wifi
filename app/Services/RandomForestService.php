<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RandomForestService
{
    private array $features = [
        'kategori_gangguan',
        'jenis_pelanggan',
        'lama_gangguan_jam',
        'jumlah_pengaduan_ulang',
        'dampak_area',
    ];

    public function seedSampleDatasetIfEmpty(): void
    {
        if (DB::table('dataset_latihs')->count() > 0) {
            return;
        }

        $samples = [
            // [kategori, jenis_pelanggan, lama_jam, ulang, dampak, label]
            [2, 3, 4.0, 2, 3, 'Tinggi'],
            [2, 3, 2.5, 1, 2, 'Tinggi'],
            [2, 2, 6.0, 2, 3, 'Tinggi'],
            [3, 3, 5.0, 3, 2, 'Tinggi'],
            [2, 1, 8.0, 2, 3, 'Tinggi'],
            [1, 3, 6.0, 3, 2, 'Tinggi'],
            [2, 2, 3.0, 1, 2, 'Sedang'],
            [1, 2, 4.0, 2, 1, 'Sedang'],
            [3, 2, 3.5, 1, 1, 'Sedang'],
            [2, 1, 2.0, 1, 1, 'Sedang'],
            [1, 1, 5.0, 2, 1, 'Sedang'],
            [4, 2, 24.0, 2, 1, 'Sedang'],
            [4, 1, 1.0, 0, 1, 'Rendah'],
            [1, 1, 0.5, 0, 1, 'Rendah'],
            [3, 1, 1.0, 0, 1, 'Rendah'],
            [4, 1, 3.0, 1, 1, 'Rendah'],
            [1, 1, 1.5, 0, 1, 'Rendah'],
            [4, 2, 1.0, 0, 1, 'Rendah'],
        ];

        $now = now();
        $rows = array_map(function ($s) use ($now) {
            return [
                'kategori_gangguan' => $s[0],
                'jenis_pelanggan' => $s[1],
                'lama_gangguan_jam' => $s[2],
                'jumlah_pengaduan_ulang' => $s[3],
                'dampak_area' => $s[4],
                'tingkat_urgensi' => $s[5],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $samples);

        DB::table('dataset_latihs')->insert($rows);
    }

    public function train(int $numTrees = 25, int $maxDepth = 5, int $minSamplesSplit = 2): int
    {
        $this->seedSampleDatasetIfEmpty();

        $rows = DB::table('dataset_latihs')->get()->map(function ($r) {
            return (array) $r;
        })->toArray();

        $count = count($rows);
        if ($count === 0) {
            return 0;
        }

        DB::table('model_trees')->truncate();
        $now = now();

        for ($t = 0; $t < $numTrees; $t++) {
            // Bootstrap sampling (pengambilan acak dengan pengembalian)
            $bootstrap = [];
            for ($i = 0; $i < $count; $i++) {
                $bootstrap[] = $rows[array_rand($rows)];
            }

            $tree = $this->buildTree($bootstrap, 0, $maxDepth, $minSamplesSplit);

            DB::table('model_trees')->insert([
                'tree_index' => $t + 1,
                'tree_json' => json_encode($tree),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $numTrees;
    }

    private function buildTree(array $rows, int $depth, int $maxDepth, int $minSamplesSplit): array
    {
        $labels = array_column($rows, 'tingkat_urgensi');
        $counts = array_count_values($labels);
        arsort($counts);
        $majorityLabel = array_key_first($counts);

        if ($depth >= $maxDepth || count($rows) < $minSamplesSplit || count($counts) === 1) {
            return [
                'is_leaf' => true,
                'label' => $majorityLabel,
            ];
        }

        // Random subset fitur (sqrt dari jumlah fitur, minimal 2)
        $shuffledFeatures = $this->features;
        shuffle($shuffledFeatures);
        $subsetSize = max(2, (int) floor(sqrt(count($shuffledFeatures))));
        $candidateFeatures = array_slice($shuffledFeatures, 0, $subsetSize);

        $bestGini = $this->giniImpurity($labels);
        $bestSplit = null;

        foreach ($candidateFeatures as $feature) {
            $values = array_unique(array_map(fn($r) => (float) $r[$feature], $rows));
            sort($values);

            for ($i = 0; $i < count($values) - 1; $i++) {
                $threshold = ($values[$i] + $values[$i + 1]) / 2.0;

                $left = [];
                $right = [];
                foreach ($rows as $r) {
                    if ((float) $r[$feature] <= $threshold) {
                        $left[] = $r;
                    } else {
                        $right[] = $r;
                    }
                }

                if (count($left) === 0 || count($right) === 0) {
                    continue;
                }

                $total = count($rows);
                $weightedGini =
                    (count($left) / $total) * $this->giniImpurity(array_column($left, 'tingkat_urgensi')) +
                    (count($right) / $total) * $this->giniImpurity(array_column($right, 'tingkat_urgensi'));

                if ($weightedGini < $bestGini) {
                    $bestGini = $weightedGini;
                    $bestSplit = [
                        'feature' => $feature,
                        'threshold' => $threshold,
                        'left' => $left,
                        'right' => $right,
                    ];
                }
            }
        }

        if (!$bestSplit) {
            return [
                'is_leaf' => true,
                'label' => $majorityLabel,
            ];
        }

        return [
            'is_leaf' => false,
            'feature' => $bestSplit['feature'],
            'threshold' => $bestSplit['threshold'],
            'left' => $this->buildTree($bestSplit['left'], $depth + 1, $maxDepth, $minSamplesSplit),
            'right' => $this->buildTree($bestSplit['right'], $depth + 1, $maxDepth, $minSamplesSplit),
        ];
    }

    private function giniImpurity(array $labels): float
    {
        $total = count($labels);
        if ($total === 0) {
            return 0.0;
        }

        $counts = array_count_values($labels);
        $impurity = 1.0;
        foreach ($counts as $c) {
            $p = $c / $total;
            $impurity -= $p * $p;
        }

        return $impurity;
    }

    public function predict(array $input): array
    {
        $trees = DB::table('model_trees')->pluck('tree_json');

        // Jika model belum pernah dilatih, latih otomatis dulu
        if ($trees->isEmpty()) {
            $this->train();
            $trees = DB::table('model_trees')->pluck('tree_json');
        }

        $votes = [];
        foreach ($trees as $json) {
            $tree = json_decode($json, true);
            $pred = $this->traverseTree($tree, $input);
            $votes[$pred] = ($votes[$pred] ?? 0) + 1;
        }

        arsort($votes);
        $bestLabel = array_key_first($votes);
        $totalVotes = max(1, array_sum($votes));
        $confidence = round((($votes[$bestLabel] ?? 0) / $totalVotes) * 100, 2);

        return [
            'tingkat_urgensi' => $bestLabel,
            'confidence_score' => $confidence,
            'votes' => $votes,
        ];
    }

    private function traverseTree(array $node, array $input): string
    {
        if (!empty($node['is_leaf'])) {
            return $node['label'];
        }

        $val = (float) ($input[$node['feature']] ?? 0);
        if ($val <= (float) $node['threshold']) {
            return $this->traverseTree($node['left'], $input);
        }

        return $this->traverseTree($node['right'], $input);
    }
}