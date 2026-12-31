from pathlib import Path
root=Path(r'C:\Users\User-011437\Desktop\Frotas\frotas_ffa')
files=['aceitetoaqui.php','aceitetoaqui04082026.php','aceitetoaqui2.php','aceitetoaquiDEV.php']
for name in files:
 p=root/name; s=p.read_text(encoding='utf-8')
 if 'mysql_query' not in s: continue
 s=s.replace('include "conecta.php";\ninclude_once "./func/log.php";', 'include "conecta.php";\n$pdo = app_db(\'FROTAS\');\ninclude_once "./func/log.php";')
 # SQL: bind all simple interpolated scalar variables in SQL strings
 import re
 def sql_rewrite(m):
  indent, var, body=m.group(1),m.group(2),m.group(3)
  names=[]
  def sub(x):
   v=x.group(1)
   if v not in names: names.append(v)
   # remove SQL quotes around a PHP value and replace with a named placeholder
   return ':'+f'p{names.index(v)}'
  body=re.sub(r"'\s*\$(\w+)\s*'",sub,body)
  body=re.sub(r'\$(\w+)',sub,body)
  args=', '.join(f"':p{i}' => ${n}" for i,n in enumerate(names))
  tail=f"\n{indent}$sqlParams = [{args}];" if names else f"\n{indent}$sqlParams = [];"
  return f'{indent}${var} = "{body}";'+tail
 s=re.sub(r'(?m)^(\s*)\$(sql\w*)\s*=\s*"((?:\\.|[^"\\])*)"\s*;',sql_rewrite,s)
 # Replace query calls and preserve a result statement for existing fetch calls.
 s=re.sub(r'\$(\w+)\s*=\s*mysql_query\(\$(\w+)\)\s*or\s*die\s*\(\s*mysql_error\(\)\s*\)\s*;',lambda m:f"${m.group(1)} = $pdo->prepare(${m.group(2)});\n"+''.join([])+f"${m.group(1)}->execute($sqlParams);",s)
 s=s.replace('mysql_fetch_array($resultado)', '$resultado->fetch(PDO::FETCH_BOTH)')
 s=s.replace('mysql_num_rows($resultado) >= 1', '$row !== false')
 if re.search(r'\bmysql_',s):
  raise SystemExit('Conversão incompleta em '+name+': '+str(re.findall(r'\bmysql_\w+',s)))
 p.write_text(s,encoding='utf-8')
 print('converted',name)
