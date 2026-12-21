import { Component, signal } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';

interface Field {
  key: string;
  label: string;
  options?: { value: number; label: string }[];
  min?: number;
  max?: number;
}

const YN = [
  { value: 0, label: 'No' },
  { value: 1, label: 'Yes' },
];
const range = (a: number, b: number) =>
  Array.from({ length: b - a + 1 }, (_, i) => ({ value: a + i, label: String(a + i) }));

@Component({
  imports: [FormsModule, DecimalPipe],
  selector: 'app-root',
  styleUrl: './app.css',
  templateUrl: './app.html',
})
export class App {
  fields: Field[] = [
    { key: 'HighBP', label: 'High blood pressure', options: YN },
    { key: 'HighChol', label: 'High cholesterol', options: YN },
    { key: 'CholCheck', label: 'Cholesterol check in last 5 years', options: YN },
    { key: 'BMI', label: 'BMI', min: 10, max: 100 },
    { key: 'Smoker', label: 'Smoked 100+ cigarettes in life', options: YN },
    { key: 'Stroke', label: 'Ever had a stroke', options: YN },
    { key: 'HeartDiseaseorAttack', label: 'Heart disease or attack', options: YN },
    { key: 'PhysActivity', label: 'Physical activity in last 30 days', options: YN },
    { key: 'Fruits', label: 'Eats fruit daily', options: YN },
    { key: 'Veggies', label: 'Eats vegetables daily', options: YN },
    { key: 'HvyAlcoholConsump', label: 'Heavy alcohol consumption', options: YN },
    { key: 'AnyHealthcare', label: 'Has health coverage', options: YN },
    { key: 'NoDocbcCost', label: 'Skipped doctor due to cost', options: YN },
    { key: 'GenHlth', label: 'General health (1 excellent - 5 poor)', options: range(1, 5) },
    { key: 'MentHlth', label: 'Bad mental health days (0-30)', min: 0, max: 30 },
    { key: 'PhysHlth', label: 'Bad physical health days (0-30)', min: 0, max: 30 },
    { key: 'DiffWalk', label: 'Difficulty walking', options: YN },
    {
      key: 'Sex',
      label: 'Sex',
      options: [
        { value: 0, label: 'Female' },
        { value: 1, label: 'Male' },
      ],
    },
    { key: 'Age', label: 'Age group (1 = 18-24 ... 13 = 80+)', options: range(1, 13) },
    { key: 'Education', label: 'Education level (1-6)', options: range(1, 6) },
    { key: 'Income', label: 'Income level (1-8)', options: range(1, 8) },
  ];

  form: Record<string, number> = {
    HighBP: 0,
    HighChol: 0,
    CholCheck: 1,
    BMI: 25,
    Smoker: 0,
    Stroke: 0,
    HeartDiseaseorAttack: 0,
    PhysActivity: 1,
    Fruits: 1,
    Veggies: 1,
    HvyAlcoholConsump: 0,
    AnyHealthcare: 1,
    NoDocbcCost: 0,
    GenHlth: 3,
    MentHlth: 0,
    PhysHlth: 0,
    DiffWalk: 0,
    Sex: 0,
    Age: 7,
    Education: 4,
    Income: 5,
  };

  result = signal<{ label: string; probability: number } | null>(null);
  error = signal('');

  email = '';
  password = '';
  token = signal('');
  history = signal<{ id: number; label: string; created: string }[]>([]);
  private api = `http://${location.hostname}:8080/api`;

  constructor(private http: HttpClient) {}

  private auth() {
    return { headers: { Authorization: `Bearer ${this.token()}` } };
  }

  login(register = false) {
    this.error.set('');
    const body = { email: this.email, password: this.password };
    this.http.post<{ token?: string }>(`${this.api}/${register ? 'register' : 'login'}`, body).subscribe({
      next: (r) => {
        if (register) return this.login();
        this.token.set(r.token ?? '');
        this.load();
      },
      error: (e) => this.error.set(e.error?.error ?? 'Unable to connect to backend!'),
    });
  }

  load() {
    this.http.get<{ id: number; label: string; created: string }[]>(`${this.api}/records`, this.auth())
      .subscribe((r) => this.history.set(r));
  }

  predict() {
    this.error.set('');
    this.http.post<any>(`${this.api}/predict`, this.form, this.auth()).subscribe({
      next: (r) => {
        this.result.set({ label: r.label, probability: r.probability });
        this.load();
      },
      error: (e) => {
        console.error('Backend connection failed:', e);
        this.result.set(null);
        this.error.set('Unable to connect to backend!');
      },
    });
  }
}
